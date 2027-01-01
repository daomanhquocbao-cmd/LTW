<?php

namespace Modules\Invoicing\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Modules\Invoicing\Services\Billing\InvoiceWorkflow;
use Modules\Invoicing\Models\InvoiceStatus;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Invoicing\Models\Invoice;
use Modules\Invoicing\Models\InvoiceSource;
use Modules\Invoicing\Services\Billing\CreateDraftInvoice;

class InvoiceController extends Controller
{
    public function dashboard(Request $request)
    {
        $range = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $query = $this->visible($request);
        if (! empty($range['from'])) {
            $query->where('created_at', '>=', Carbon::parse($range['from'], self::TZ)->startOfDay()->utc());
        }
        if (! empty($range['to'])) {
            $query->where('created_at', '<=', Carbon::parse($range['to'], self::TZ)->endOfDay()->utc());
        }
        $counts = [
            'Nháp' => (clone $query)->where('status', 'draft')->count(),
            'Chờ duyệt' => (clone $query)->where('status', 'pending_approval')->count(),
            'Đã phát hành' => (clone $query)->where('status', 'issued')->count(),
            'Quá hạn' => (clone $query)->whereIn('status', ['issued', 'partially_paid'])
                ->whereDate('due_date', '<', now(self::TZ)->toDateString())->count(),
        ];
        $totals = (clone $query)->selectRaw('status, currency, sum(total) as amount')
            ->groupBy('status', 'currency')->orderBy('status')->get();
        $pending = (clone $query)->where('status', 'pending_approval')->oldest('id')->limit(10)->get();

        return view('invoicing::dashboard', compact('counts', 'totals', 'pending', 'range'));
    }

    public function index(Request $request)
    {
        $filter = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::enum(InvoiceStatus::class)],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $invoices = $this->visible($request)->with('number')
            ->when($filter['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filter['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->whereLike('partner_name', "%{$v}%")
                ->orWhereHas('number', fn ($n) => $n->whereLike('number', "%{$v}%"))))
            ->when($filter['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', Carbon::parse($v, self::TZ)->startOfDay()->utc()))
            ->when($filter['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', Carbon::parse($v, self::TZ)->endOfDay()->utc()))
            ->latest('id')->paginate(20)->withQueryString();

        return view('invoicing::invoices.index', compact('invoices', 'filter'));
    }

    public function approvals(Request $request, InvoiceWorkflow $workflow)
    {
        try {
            $limit = $workflow->limit();
        } catch (ValidationException $e) {
            return redirect()->route('invoicing.invoices.index')->withErrors($e->errors());
        }
        $invoices = Invoice::whereIn('status', ['pending_approval', 'pending_issue'])->oldest('id')->get();
        $selected = $invoices->firstWhere('id', (int) $request->query('invoice')) ?? $invoices->first();
        $selected?->load('items', 'number');
        $sources = InvoiceSource::whereIn('id', $selected?->items->pluck('invoice_source_id')->filter() ?? [])->get()->keyBy('id');

        return view('invoicing::approvals', compact('invoices', 'selected', 'sources', 'limit'));
    }

    public function submit(Request $request, Invoice $invoice, InvoiceWorkflow $workflow)
    {
        $this->ownOrAdmin($request, $invoice);
        $version = $this->version($request);

        return $this->act(fn () => $workflow->submit($request->user(), $invoice->id, $version), 'Đã gửi duyệt.');
    }

    public function issue(Request $request, Invoice $invoice, InvoiceWorkflow $workflow)
    {
        $request->validate(['confirmed' => ['accepted']], ['confirmed.accepted' => 'Hãy xác nhận đã đối chiếu với đơn nguồn.']);
        $version = $this->version($request);

        return $this->act(function () use ($request, $invoice, $workflow, $version) {
            return $workflow->issue($request->user(), $invoice->id, $version);
        });
    }

    public function reject(Request $request, Invoice $invoice, InvoiceWorkflow $workflow)
    {
        $version = $this->version($request);

        return $this->act(fn () => $workflow->reject($request->user(), $invoice->id, $version, (string) $request->input('reason')), 'Đã từ chối, hóa đơn trở về nháp.');
    }

    public function cancel(Request $request, Invoice $invoice, InvoiceWorkflow $workflow)
    {
        $this->ownOrAdmin($request, $invoice);
        $version = $this->version($request);

        return $this->act(fn () => $workflow->cancel($request->user(), $invoice->id, $version, (string) $request->input('reason')), 'Đã hủy hóa đơn.');
    }

    public function create(Request $request, CreateDraftInvoice $service)
    {
        try {
            [$policy] = $service->policy();
        } catch (ValidationException $e) {
            return redirect()->route('invoicing.invoices.index')->withErrors($e->errors());
        }
        $orders = InvoiceSource::select('source_type', 'source_code')->distinct()->orderBy('source_code')->get();
        $code = (string) $request->query('source_code', '');
        $lines = $code === '' ? collect() : InvoiceSource::where('source_type', (string) $request->query('source_type'))
            ->where('source_code', $code)->orderBy('source_line')->get();
        $remaining = $lines->mapWithKeys(fn ($s) => [$s->id => $service->remaining($s, $policy)]);
        $key = old('idempotency_key', (string) Str::uuid());

        return view('invoicing::invoices.create', compact('orders', 'lines', 'remaining', 'policy', 'key'));
    }

    public function store(Request $request, CreateDraftInvoice $service)
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'quantities' => ['required', 'array', 'max:200'],
            'quantities.*' => ['nullable', 'string', 'max:20'],
        ]);
        $invoice = $service->handle($request->user(), $data['idempotency_key'], $data['quantities']);

        return redirect()->route('invoicing.invoices.show', $invoice)->with('status', 'Đã lưu hóa đơn nháp.');
    }

    public function show(Request $request, Invoice $invoice)
    {
        $user = $request->user();
        abort_unless($user->can('invoicing.approve') || $user->can('invoicing.issue')
            || (int) $invoice->created_by === (int) $user->id, 403);
        $invoice->load('items', 'taxes', 'number', 'approvals');

        return view('invoicing::invoices.show', compact('invoice'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $this->ownOrAdmin($request, $invoice);
        $data = $request->validate([
            'version' => ['required', 'integer'],
            'partner_name' => ['nullable', 'string', 'max:255'],
            'partner_tax_code' => ['nullable', 'string', 'max:30'],
            'due_date' => ['nullable', 'date'],
        ]);
        // Chỉ sửa được bản nháp đúng phiên bản.
        $updated = Invoice::whereKey($invoice->id)->where('status', 'draft')->where('version', $data['version'])->update([
            'partner_name' => $data['partner_name'] ?? '',
            'partner_tax_code' => $data['partner_tax_code'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'version' => $data['version'] + 1,
        ]);
        if (! $updated) {
            return $this->conflict('Hồ sơ đã đổi hoặc không còn là nháp. Tải lại trang rồi thao tác lại.');
        }

        return back()->with('status', 'Đã lưu thay đổi.');
    }

    private const TZ = 'Asia/Ho_Chi_Minh';

    /** Người duyệt/phát hành thấy tất cả; người khác chỉ thấy hóa đơn của mình. */
    private function visible(Request $request)
    {
        $user = $request->user();
        $all = $user->can('invoicing.approve') || $user->can('invoicing.issue');

        return Invoice::query()->when(! $all, fn ($q) => $q->where('created_by', $user->id));
    }

    private function version(Request $request): int
    {
        return (int) $request->validate(['version' => ['required', 'integer']])['version'];
    }

    private function act(\Closure $action, ?string $message = null)
    {
        try {
            $invoice = $action();
        } catch (ConflictHttpException $e) {
            return $this->conflict($e->getMessage());
        }
        $message ??= $invoice->status === InvoiceStatus::Issued
            ? 'Đã phát hành hóa đơn.' : 'Đã cấp số, dịch vụ ngoài chưa xác nhận: chờ đối soát.';

        return redirect()->route('invoicing.invoices.show', $invoice)->with('status', $message);
    }

    private function conflict(string $message)
    {
        return response()->view('invoicing::conflict', ['message' => $message], 409);
    }

    private function ownOrAdmin(Request $request, Invoice $invoice): void
    {
        abort_unless($request->user()->is_super_admin || (int) $invoice->created_by === (int) $request->user()->id, 403);
    }
}
