<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\ShippingController;
use App\Models\AssistancePolicy;
use App\Models\AssistanceRequest;
use App\Models\Distribution;
use App\Services\Biteship;
use App\Services\DistributionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Session\Store;
use Illuminate\Session\ArraySessionHandler;

class OperatorDistributionController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless(in_array($request->user()->staff_role, ['operator', 'super_admin'], true) && $request->user()->account_status === 'active', 403);
    }

    private function row(AssistanceRequest $item, ?float $packageCost = null): array
    {
        $d = Distribution::where('request_id', $item->id)->first();
        $delivery = $d ? DB::table('deliveries')->where('distribution_id', $d->id)->first() : null;
        return ['id' => $item->id, 'recipient_name' => $item->recipient_name, 'owner_id' => $item->user_id,
            'contact_phone' => $item->contact_phone, 'need_description' => $item->need_description,
            'assistance_type' => $item->assistance_type, 'fulfillment_method' => $item->fulfillment_method,
            'package_amount' => $item->staplesPackageAmount($packageCost),
            'delivery_address' => $item->delivery_address, 'requested_amount' => $item->requested_amount,
            'payment_provider' => $item->recipient_payment_provider, 'account_number' => $item->recipient_account_number, 'account_name' => $item->recipient_account_name,
            'status' => $item->status, 'created_at' => $item->created_at?->toIso8601String(),
            'distribution' => $d ? collect($d->getAttributes())->only(['id', 'assistance_amount', 'shipping_fee', 'transfer_fee', 'status', 'disbursed_at', 'completed_at'])->all() : null,
            'delivery' => $delivery ? ['order_id' => $delivery->biteship_order_id, 'status' => $delivery->biteship_status,
                'waybill' => $delivery->external_reference, 'courier' => \App\Support\ServiceLabel::display($delivery->provider_name)] : null];
    }

    public function index(Request $request, Biteship $api)
    {
        $this->guard($request);
        $request->validate(['page' => 'nullable|integer|min:1', 'q' => 'nullable|string|max:150',
            'status' => 'nullable|in:pending,preparing,disbursed,completed,cancelled,rejected,stopped', 'shipping_only' => 'nullable|boolean']);
        $query = AssistanceRequest::active()->with('currentReview');
        if ($request->boolean('shipping_only')) $query->where('fulfillment_method', 'external_delivery');
        if ($request->filled('q')) {
            $search = '%'.$request->string('q')->toString().'%';
            $query->where(fn ($q) => $q->where('recipient_name', 'like', $search)->orWhere('need_description', 'like', $search));
        }
        if ($request->filled('status')) {
            $status = $request->input('status');
            if (in_array($status, ['pending', 'cancelled', 'rejected'], true)) $query->where('status', $status);
            else $query->whereIn('id', Distribution::where('status', $status)->select('request_id'));
        }
        $items = $query->latest('id')->paginate(20);
        $base = Distribution::whereHas('request', fn ($q) => $q->active());
        $packageCost = AssistancePolicy::maxCostFor('staples', AssistancePolicy::find(1));
        return ['data' => $items->getCollection()->map(fn ($r) => $this->row($r, $packageCost)),
            'current_page' => $items->currentPage(), 'last_page' => $items->lastPage(),
            'summary' => ['total' => (clone $base)->count(), 'preparing' => (clone $base)->where('status', 'preparing')->count(),
                'in_transit' => (clone $base)->where('status', 'disbursed')->count(),
                'completed' => (clone $base)->where('status', 'completed')->count(),
                'stopped' => (clone $base)->where('status', 'stopped')->count()], 'biteship_mode' => $api->mode()];
    }

    public function create(Request $request, DistributionService $service)
    {
        $this->guard($request);
        $data = $request->validate(['request_id' => 'required|integer|min:1', 'assistance_amount' => 'sometimes|numeric|gt:0', 'transfer_fee' => 'nullable|numeric|min:0']);
        if (! isset($data['assistance_amount']) && AssistanceRequest::active()->findOrFail($data['request_id'])->assistance_type !== 'staples') {
            throw \Illuminate\Validation\ValidationException::withMessages(['assistance_amount' => 'Nominal bantuan wajib diisi.']);
        }
        $d = $service->create($request->user(), $data);
        return response()->json(['data' => $this->row($d->request)], 201);
    }

    public function disburse(Request $request, Distribution $distribution, DistributionService $service)
    {
        $this->guard($request);
        $request->validate(['proof' => [\Illuminate\Validation\Rule::requiredIf($distribution->needsTransferProof()), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $path = $request->file('proof')?->store('distribution-proofs/'.$distribution->id, 'local');
        try { $d = $service->disburse($distribution, $request->user(), $path); }
        catch (\Throwable $e) { if ($path) Storage::disk('local')->delete($path); throw $e; }
        return ['data' => $this->row($d->request)];
    }

    public function complete(Request $request, Distribution $distribution, DistributionService $service)
    {
        $this->guard($request);
        // Goods require the existing receipt review workflow on the web.
        abort_unless($distribution->request->fulfillment_method === 'transfer', 409, 'Bukti penerimaan barang ditinjau melalui web admin.');
        $d = $service->complete($distribution, $request->user());
        return ['data' => $this->row($d->request)];
    }

    private function key(Request $request, Distribution $d): string
    {
        return 'operator-shipping:'.$request->user()->id.':'.$d->id;
    }

    private function session(Request $request): void
    {
        $session = new Store('operator-shipping', new ArraySessionHandler(120));
        $session->start();
        $request->setLaravelSession($session);
    }

    public function quote(Request $request, Distribution $distribution, Biteship $api, ShippingController $shipping)
    {
        $this->guard($request);
        Cache::forget($this->key($request, $distribution));
        $this->session($request);
        $shipping->quote($request, $distribution, $api);
        $quote = $request->session()->get('shipping_quote_'.$distribution->id);
        Cache::put($this->key($request, $distribution), $quote, now()->addMinutes(10));
        return ['data' => ['rates' => $quote['rates'], 'nonce' => $quote['nonce'], 'mode' => $quote['mode']]];
    }

    public function book(Request $request, Distribution $distribution, Biteship $api, ShippingController $shipping)
    {
        $this->guard($request);
        $request->validate(['confirmed' => 'required|accepted', 'mode' => 'required|in:test,live', 'nonce' => 'required|string', 'service' => 'required|integer|min:0']);
        abort_unless($api->mode() !== 'unknown' && $request->input('mode') === $api->mode(), 409, 'Mode pengiriman berubah. Cek ongkir kembali.');
        if (DB::table('deliveries')->where('distribution_id', $distribution->id)->whereNotNull('biteship_order_id')->exists()) {
            return ['data' => $this->row($distribution->request)];
        }
        $this->session($request);
        $request->session()->put('shipping_quote_'.$distribution->id, Cache::get($this->key($request, $distribution)));
        $shipping->book($request, $distribution, $api);
        Cache::forget($this->key($request, $distribution));
        return ['data' => $this->row($distribution->request)];
    }

    public function track(Request $request, Distribution $distribution, Biteship $api)
    {
        $this->guard($request);
        $delivery = DB::table('deliveries')->where('distribution_id', $distribution->id)->whereNotNull('biteship_order_id')->first();
        abort_unless($delivery, 404);
        return ['data' => $api->tracking($delivery)];
    }
}


