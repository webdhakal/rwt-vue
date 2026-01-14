<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Models\Area;
use App\Models\City;
use App\Models\User;
use Inertia\Inertia;
use App\Models\Store;
use App\Models\Option;
use App\Models\Status;
use Mockery\Exception;
use App\Models\Address;
use App\Models\Comment;
use App\Models\Product;
use App\Enum\StatusEnum;
use App\Models\Employee;
use App\Models\Followup;
use App\Models\Logistic;
use App\Helpers\Functions;
use App\Models\OrderTrack;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\AreaGroupList;
use App\Models\DiscountUsage;
use App\Models\PaymentGateway;
use App\Enum\FollowupStatusEnum;
use App\Jobs\SendDefaultEmailJob;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\PaymentGateway\PaymentManage;
use App\Notifications\GeneralNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Frontend\DiscountApplyController;

class OldOrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'status' => ['in:dispatched,pending,delivered,returned,all,unprocessed'],
            'field' => ['in:user_id,product_id,status_id,payment_status'],
            'per_page' => ['nullable', 'in:10,20,50'],
        ]);


        $is_isolated = false;

        $query = Order::query()
            ->with(
                [
                    'address',
                    'billingAddress',
                    'shippingAddress',
                    'customer.address',
                    'order_items.product.parent' => function ($query) {
                        $query->withTrashed()->select(['id', 'sku', 'name']);
                    },
                    'status:id,name',
                    'city:id,name',
                    'area:id,name',
                ]
            );

        if (request()->has(['search'])) {
            $searchVal = request('search');
            if (is_numeric($searchVal) && strlen($searchVal) < 4) {
                $query->where(function ($squery) use ($searchVal) {
                    $squery->where('orders.id', 'LIKE', $searchVal . '%')
                        ->orWhere('orders.logistic_order_id', 'LIKE', $searchVal . '%');
                });
            } else {

                if ($is_isolated) {
                    $query->where(function ($squery) use ($searchVal) {
                        $squery->where('orders.id', 'LIKE', $searchVal . '%');
                    })->orWhere(function ($query) use ($searchVal) {
                        $query->whereHas('customer', function ($subquery) use ($searchVal) {
                            $subquery
                                ->where('phone', 'LIKE', $searchVal . '%')
                                ->orWhere('phone2', 'LIKE', $searchVal . '%')
                                ->orWhere('name', 'LIKE', '%' . $searchVal . '%')
                                ->orWhere('email', 'LIKE', '%' . $searchVal . '%');
                        })->where('created_by', Auth::id());
                    })
                        ->orWhereHas('customer', function ($subquery) {
                            $subquery
                                ->where('phone', request('search'))
                                ->orWhere('phone2', request('search'));
                        });
                } else {
                    $query
                        ->where(function ($squery) use ($searchVal) {
                            $squery->where('orders.id', 'LIKE', $searchVal . '%');
                        })
                        ->orWhereHas('customer', function ($subquery) use ($searchVal) {

                            $subquery
                                ->where('phone', 'LIKE', $searchVal . '%')
                                ->orWhere('phone2', 'LIKE', $searchVal . '%')
                                ->orWhere('name', 'LIKE', '%' . $searchVal . '%')
                                ->orWhere('email', 'LIKE', '%' . $searchVal . '%');
                        });
                }
            }
        } else {
            if (request()->has(['status'])) {
                switch (request('status')) {
                    case 'pending':
                        $query->whereIn(
                            'status_id',
                            [
                                StatusEnum::CREATED,
                                StatusEnum::ORDER_PICK_UP,
                                StatusEnum::HOLD,
                                StatusEnum::RESCHEDULE
                            ]
                        );
                        break;
                    case 'dispatched':
                        $query->where('status_id', StatusEnum::SENT_FOR_DELIVERY);
                        break;
                    case 'delivered':
                        $query->where('status_id', StatusEnum::DELIVERED);
                        break;
                    case 'returned':
                        $query->where('status_id', StatusEnum::RETURNED);
                        break;
                    case 'unprocessed':
                        $query->where('status_id', StatusEnum::CREATED);
                        break;
                    default:
                        break;
                }
            }

            // if range_status is today set from and to today date as YYYY-mm-dd
            if (request('range_status') == 'today') {
                $query->whereDate('created_at', Carbon::today());
            }

            // for unprocessed orders
            if (request('from_alert')) {
                $query->whereDate('created_at', '<', Carbon::today());
            } else {
                if (request()->has(['from', 'to'])) {
                    $query->whereDate('created_at', '>=', request('from'))
                        ->whereDate('created_at', '<=', request('to'));
                }

                if ($request->has('from') && !$request->has('to')) {
                    $query->whereDate('created_at', '>=', request('from'))
                        ->whereDate('created_at', '<=', Carbon::today());
                }
                if (!$request->has('from') && $request->has('to')) {
                    $query->whereDate('created_at', '<=', request('to'));
                }
            }


            if (request()->has(['field', 'direction'])) {
                $query->orderBy(request('field'), request('direction'));
            } else {
                $query->orderByDesc('id');
            }
            if ($is_isolated) {
                $query->where('created_by', Auth::id());
            }
        }


        $orders = fn() => $query->paginate($request->input('per_page', 10))->withQueryString();
        $unprocessed_orders_count = fn() => Order::where('status_id', StatusEnum::CREATED)
            ->whereDate('created_at', '<', Carbon::today())
            ->count();
        return Inertia::render(
            'Admin/Orders/Index',
            [
                'orders' => $orders,
                'unprocessed_count' => $unprocessed_orders_count,
                'order_statuses' => fn() => Status::get(),
                'filters' => fn() => request()->all(['search', 'field', 'direction', 'status', 'from', 'to', 'per_page']),
                'selected_status' => fn() => request('status') ?? 'all',
                'range_status' => fn() => request('range_status') ?? 'all',
            ]
        );
    }

    public function labels_print(Request $request)
    {
        $request->validate([
            'status' => ['in:created,pickup,hold,all,printed'],
            'range_status' => ['in:today,custom'],
            'store_id' => ['exists:stores,id'],
        ]);

        // exclude automated logistics by default
        if (!$request->has('include_automated')) {
            $request->merge(['include_automated' => false]);
        }

        $query = Order::query()
            ->with(
                [
                    'address',
                    'customer.address',
                    'order_items.product' => function ($query) {
                        $query->withTrashed()->select(['id', 'parent_id', 'name']);
                    },
                    'rider:id,name',
                    'order_items.product.parent',
                    'status:id,name',
                    'store:id,name',
                    'city:id,name',
                    'area:id,name'
                ]
            );


        if (request()->has(['search']) && !empty(request('search'))) {
            $searchVal = '%' . request('search') . '%';
            $query->where('user_id', 'LIKE', $searchVal)
                ->orWhere('id', 'LIKE', $searchVal)
                ->orWhereHas('customer', function ($query) use ($searchVal) {
                    $query->where('name', 'like', $searchVal)
                        ->orWhere('phone', 'like', $searchVal)
                        ->orWhere('email', 'like', $searchVal);
                });
        } else {
            if (request()->has(['status'])) {
                if (request('status') != 'printed') {
                    $query->where(function ($query) {
                        $query->whereNull('attributes->printed')
                            ->orWhere('attributes->printed', 0);
                    });
                }
                switch (request('status')) {
                    case 'created':
                        $query->whereIn(
                            'status_id',
                            [StatusEnum::CREATED]
                        );
                        break;
                    case 'pickup':
                        $query->where('status_id', StatusEnum::ORDER_PICK_UP);
                        break;
                    case 'hold':
                        $query->where('status_id', StatusEnum::HOLD);
                        break;
                    case 'printed':
                        $query->where('attributes->printed', 1);
                        break;
                    default:
                        $query->whereIn(
                            'status_id',
                            [
                                StatusEnum::CREATED,
                                StatusEnum::ORDER_PICK_UP,
                                StatusEnum::HOLD
                            ]
                        );
                        break;
                }
            }

            // if range_status is today set from and to to today date as YYYY-mm-dd
            if (request('range_status') == 'today') {
                $query->whereDate('created_at', Carbon::today());
            } else {
                // date filter
                if (request()->has(['to'])) {
                    $query->whereDate('created_at', '<=', request('to'));
                }
                if (request()->has(['from'])) {
                    $query->whereDate('created_at', '>=', request('from'));
                }
            }

            if (request('city')) {
                $query->whereIn('city_id', request('city'));
            }

            // if user has store id then limit the order to that store
            if (Auth::user()->store_id != null) {
                $query->where('store_id', Auth::user()->store_id);
            } else {
                if (request('store_id')) {
                    $query->where('store_id', request('store_id'));
                }
            }

            // handling orders from automated logistics
            if (!request('include_automated')) {
                $query->where(function ($query) {
                    $query->whereNull('logistic_id');
                });
            }
        }

        // order by id desc
        $query->orderByDesc('id');

        return Inertia::render(
            'Admin/Orders/Labels',
            [
                'orders' => fn() => $query->paginate(20)->withQueryString(),
                'locations' => City::select(['id', 'name'])->where('status', 1)->get(),
                'stores' => Store::select(['id', 'name'])->when(
                    Auth::user()->store_id != null,
                    function ($query) {
                        $query->where('id', Auth::user()->store_id);
                    }
                )->get(),
                'order_statuses' => Status::get(),
                'filters' => request()->all(['search', 'field', 'direction', 'status', 'from', 'to']),
                'selected_status' => request('status') ?? 'all',
                'range_status' => request('range_status') ?? 'all',
                'include_automated' => request('include_automated')
            ]
        );
    }


    public function create(Request $request, $id = null)
    {

        $default_delivery_charge = Option::where('key', 'default_delivery_charge')
            ->first()->value ?? null;

        if ($default_delivery_charge != null && $default_delivery_charge != '') {
            $active_areas = Area::pluck('id')->toArray();
        } else {
            $active_areas = AreaGroupList::pluck('city_area_id')->toArray();
        }

        $order = [];

        if ($id) {
            $order = Order::with([
                'address',
                'customer.address',
                'store',
                'order_items.product' => function ($query) {
                    $query->withTrashed();
                },
                'order_items.product.parent.image',
                'order_items.product.image'
            ])
                ->findOrFail($id);
        }


        return Inertia::render('Admin/Orders/Create', [
            'products' => fn() => Product::select([
                'id',
                'name',
                'sku',
                'parent_id',
                'sell_price',
                'has_variant',
                'stock',
                'backorder'
            ])
                ->with(
                    [
                        'product_variations:id,name,parent_id,sell_price,has_variant,stock,backorder',
                        'image:id,name,imageable_id'
                    ]
                )
                ->whereNull('parent_id')
                ->when($request->input('product_search'), function ($query) use ($request) {
                    $query->where('name', 'LIKE', '%' . $request->input('product_search') . '%')
                        ->orWhere('sku', 'LIKE', '%' . $request->input('product_search') . '%');
                })
                ->where('status', 1)
                ->latest()
                ->simplePaginate(10),
            'locations' => fn() => City::select(['id', 'name'])
                ->with([
                    'areas' => function ($query) use ($active_areas) {
                        $query->whereIn('id', $active_areas)
                            ->select(['city_id', 'id', 'name', 'tags']);
                    }
                ])->where('status', 1)->get(),
            'countries' => fn() => City::select(['id', 'name'])
                ->where('status', 1)->get(),
            'states_zones' => fn() => Area::select(['id', 'city_id', 'name'])
                ->whereIn('id', $active_areas)->get(),
            'delivery_options' => [
                ['value' => 'collect_from_warehouse', 'label' => 'Collect from Warehouse'],
                ['value' => 'deliver_asap', 'label' => 'Deliver as Soon as Possible'],
                ['value' => 'deliver_future_date', 'label' => 'Deliver on a Future Date'],
            ],
            'payment_modes' => [
                ['value' => 'credit_account', 'label' => 'Credit Account'],
                ['value' => 'master_card', 'label' => 'Master Card'],
            ],
            'shipping_types' => [
                ['value' => 'flat_rate', 'label' => 'Flat Rate'],
                ['value' => 'local_pickup', 'label' => 'Local Pickup'],
            ],
            'order' => $order,
            'default_delivery_charge' => $default_delivery_charge,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(
            [
                'order_items' => 'required| array',
                'order_items.*.quantity' => 'required|numeric|min:1',
                'customer_phone' => 'required|numeric|min_digits:7|max_digits:11',
                'amount' => 'numeric|max:9999999.99',
                'discount' => 'nullable|numeric|min:0',
                'payment_method' => 'required',
                'payment_status' => 'required|in:paid,unpaid,partial',
                'pre_paid' => 'nullable| numeric',
                'delivery_charge' => 'nullable|numeric|min:0',
                'area_id' => 'required| exists:city_area,id',
                'store_id' => 'required| exists:stores,id',
                'logistic_id' => 'nullable | exists:logistics,id',
                'branch_name' => 'required_unless:logistic_id,null',
                'delivery_by' => 'nullable|exists:users,id',
                'created_at' => 'nullable|date|before_or_equal:now',

                // Billing Address fields
                'billing_customer_name' => 'required|string|max:255',
                'billing_country_id' => 'required|exists:city,id',
                'billing_state_zone_id' => 'required|exists:city_area,id',
                'billing_city' => 'required|string|max:255',
                'billing_postal_code' => 'nullable|string|max:20',
                'billing_full_address' => 'required|string',

                // Shipping Address fields (optional, can use billing if same)
                'use_billing_as_shipping' => 'boolean',
                'shipping_customer_name' => 'required_if:use_billing_as_shipping,false|string|max:255',
                'shipping_country_id' => 'required_if:use_billing_as_shipping,false|exists:city,id',
                'shipping_state_zone_id' => 'required_if:use_billing_as_shipping,false|exists:city_area,id',
                'shipping_city' => 'required_if:use_billing_as_shipping,false|string|max:255',
                'shipping_postal_code' => 'nullable|string|max:20',
                'shipping_full_address' => 'required_if:use_billing_as_shipping,false|string',

                // Delivery options
                'delivery_option' => 'required|in:collect_from_warehouse,deliver_asap,deliver_future_date',
                'delivery_date' => 'required_if:delivery_option,deliver_future_date|nullable|date|after:today',

                // Payment mode
                'payment_mode' => 'required|in:credit_account,master_card',

                // Shipping type
                'shipping_type' => 'required|in:flat_rate,local_pickup',
                'shipping_fee' => 'required_if:shipping_type,flat_rate|nullable|numeric|min:0',
            ],
            [],
            [
                'area_id' => 'Location',
                'store_id' => 'Store',
                'billing_country_id' => 'Billing Country',
                'billing_state_zone_id' => 'Billing State/Zone',
                'shipping_country_id' => 'Shipping Country',
                'shipping_state_zone_id' => 'Shipping State/Zone',
            ]
        );

        try {
            $id = null;
            DB::transaction(function () use ($request, &$id) {
                // create or update user based on phone number
                $user = User::where('phone', $request->customer_phone)->first();
                if ($user) {
                    if ($user->hasRole('Customer')) {
                        $user->update([
                            'name' => $request->customer_name ?? $request->customer_phone,
                            'phone2' => $request->customer_phone2,
                        ]);
                    }
                } else {
                    $user = User::create([
                        'name' => $request->customer_name ?? $request->customer_phone,
                        'phone' => $request->customer_phone,
                        'phone2' => $request->customer_phone2,
                        'email' => $request->customer_email,
                        // random string as password
                        'password' => bcrypt(Str::random(5)),
                    ]);
                    // set user a customer role
                    $user->assignRole('Customer');
                }

                $city_id = Area::find($request->area_id)?->city_id;

                // Create billing address
                $billingAddress = Address::create([
                    'customer_name' => $request->billing_customer_name,
                    'country_id' => $request->billing_country_id,
                    'state_zone_id' => $request->billing_state_zone_id,
                    'city' => $request->billing_city,
                    'postal_code' => $request->billing_postal_code,
                    'full_address' => $request->billing_full_address,
                    'nearest' => $request->customer_nearest ?? '',
                    'type' => 'billing',
                ]);

                // Create shipping address
                $shippingAddress = null;
                if ($request->use_billing_as_shipping) {
                    // Create a copy of billing address for shipping
                    $shippingAddress = Address::create([
                        'customer_name' => $request->billing_customer_name,
                        'country_id' => $request->billing_country_id,
                        'state_zone_id' => $request->billing_state_zone_id,
                        'city' => $request->billing_city,
                        'postal_code' => $request->billing_postal_code,
                        'full_address' => $request->billing_full_address,
                        'nearest' => $request->customer_nearest ?? '',
                        'type' => 'shipping',
                    ]);
                } else {
                    $shippingAddress = Address::create([
                        'customer_name' => $request->shipping_customer_name,
                        'country_id' => $request->shipping_country_id,
                        'state_zone_id' => $request->shipping_state_zone_id,
                        'city' => $request->shipping_city,
                        'postal_code' => $request->shipping_postal_code,
                        'full_address' => $request->shipping_full_address,
                        'nearest' => $request->customer_nearest ?? '',
                        'type' => 'shipping',
                    ]);
                }

                // Legacy address for backward compatibility (now stored in new addresses table)
                $legacyAddress = Address::create([
                    'customer_name' => $request->customer_name ?? $request->billing_customer_name ?? '',
                    'country_id' => $request->billing_country_id ?? $city_id,
                    'state_zone_id' => $request->billing_state_zone_id ?? $request->area_id,
                    'full_address' => $request->billing_full_address,
                    'nearest' => $request->customer_nearest ?? '',
                    'type' => 'billing',
                ]);

                if ($user->address_id == null) {
                    $user->address_id = $legacyAddress->id;
                    $user->save();
                }

                $id = $order = Order::create([
                    'user_id' => $user->id,
                    'store_id' => $request->store_id,
                    'city_id' => $city_id,
                    'area_id' => $request->area_id,
                    'address_id' => $legacyAddress->id,

                    // New billing and shipping fields
                    'billing_address_id' => $billingAddress->id,
                    'shipping_address_id' => $shippingAddress->id,
                    'delivery_option' => $request->delivery_option,
                    'delivery_date' => $request->delivery_option === 'deliver_future_date' ?
                        Carbon::parse($request->delivery_date) : null,
                    'payment_mode' => $request->payment_mode,
                    'shipping_type' => $request->shipping_type,
                    'shipping_fee' => $request->shipping_type === 'flat_rate' ?
                        $request->shipping_fee : 0,

                    'total_amount' => $request->amount - ($request->discount ?: 0),
                    'discount_amount' => $request->discount ?: 0,
                    'delivery_charge' => $request->delivery_charge ?: 0,
                    'payment_method' => $request->payment_method,
                    'notes' => $request->notes,
                    'payment_status' => $request->payment_status,
                    'pre_paid' => 0,
                    'expected_delivery' => $request->expected_delivery ?? Carbon::today(),
                    'logistic_id' => $request->logistic_id,
                    'branch_name' => $request->branch_name,
                    'delivery_by' => $request->delivery_by,
                    'created_by' => Auth::id(),
                    'last_updated_by' => Auth::id(),
                    'attributes' => [
                        'stock_status' => 'free',
                    ],
                    'created_at' => $request->created_at ? Carbon::parse($request->created_at) : now(),
                ]);

                if ($request->delivery_instruction) {
                    $orderattr = $order->attributes;
                    $orderattr['delivery_instruction'] = $request->delivery_instruction ?? '';
                    $order->attributes = $orderattr;
                    $order->save();
                }



                // if payment status is paid then create payment record
                if ($request->payment_status != 'unpaid') {
                    $prePaidAmount = ($request->payment_status == 'paid') ? $id->pending_amount : $request->pre_paid;

                    $id->pre_paid = $prePaidAmount;
                    $id->payments()->create([
                        'payment_method' => $request->payment_method,
                        'remarks' => 'Entry on order creation.',
                        'amount' => $prePaidAmount,
                        'user_id' => Auth::id(),
                    ]);
                    $id->save();
                }


                // Decide for order pick up status
                $auto_pickup = 0;

                foreach ($request->order_items as $product) {
                    $tempProduct = Product::with('parent')->find($product['id']);
                    if ($tempProduct) {
                        $order->order_items()->updateOrCreate(
                            [
                                'product_id' => $tempProduct->id,
                            ],
                            [
                                'item_name' => $tempProduct->parent ? $tempProduct?->parent?->sku . ' ' . $tempProduct?->parent?->name . '/' . $tempProduct->name : $tempProduct->sku . ' ' . $tempProduct->name,
                                'quantity' => $product['quantity'],
                                'unit_price' => $tempProduct->sell_price,
                                'cost_per_item' => $tempProduct->cost_per_item,
                            ]
                        );
                    }
                    if ($product['id'] == 0) {
                        $order->order_items()->create(
                            [
                                'product_id' => 0,
                                'item_name' => $product['name'],
                                'quantity' => $product['quantity'],
                                'unit_price' => $product['sell_price'],
                                'cost_per_item' => $product['cost_per_item'] ?? null,
                            ]
                        );
                    }
                }

                OrderTrack::updateOrCreate([
                    'order_id' => $order->id,
                    'status_id' => StatusEnum::CREATED,
                ], [

                    'change_status_by' => Auth::id()
                ]);

                if (($request->logistic_id || $request->delivery_by) && $auto_pickup) {
                    OrderTrack::updateOrCreate([
                        'order_id' => $order->id,
                        'status_id' => StatusEnum::ORDER_PICK_UP,
                    ], [

                        'change_status_by' => Auth::id()
                    ]);
                }

                // reducing the stock
                Functions::captureOrderStock($id->id);
            });

            if ($id) {
                return redirect()->route('orders.create')->with('success', 'Order created successfully!.');
            } else {
                return redirect()->back()->with('error', 'Order not created.');
            }
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $default_delivery_charge = Option::where('key', 'default_delivery_charge')->first()->value ?? null;
        if ($default_delivery_charge != null && $default_delivery_charge != '') {
            $active_areas = Area::pluck('id')->toArray();
        } else {
            $active_areas = AreaGroupList::pluck('city_area_id')->toArray();
        }

        $order = Order::with([
            'address',
            'billingAddress',
            'shippingAddress',
            'customer.address',
            'store',
            'order_items.product' => function ($query) {
                $query->withTrashed();
            },
            'order_items.product.parent.image',
            'order_items.product.image'
        ])
            ->findOrFail($id);
        return Inertia::render('Admin/Orders/Edit', [
            'order' => $order,
            'products' => Product::select(
                ['id', 'name', 'sku', 'parent_id', 'sell_price', 'has_variant', 'stock', 'backorder']
            )
                ->with(
                    'product_variations:id,name,parent_id,sell_price,has_variant,stock,backorder',
                    'image:id,name,imageable_id'
                )
                ->whereNull('parent_id')->get(),
            'locations' => City::select(['id', 'name'])
                ->with([
                    'areas' => function ($query) use ($active_areas) {
                        $query->whereIn('id', $active_areas)
                            ->select(['city_id', 'id', 'name', 'tags']);
                    }
                ])->where('status', 1)->get(),
        ]);
    }

    public function update(Request $request, $id)
    {
        // dd($request->order_items);
        $request->validate([
            'order_items' => 'required| array',
            'order_items.*.quantity' => 'required|numeric|min:1',
            'customer_phone' => 'required|unique:users,phone,' . $request->customer_id,
            'amount' => 'numeric|max:9999999.99',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required',
            'delivery_charge' => 'required',
            'city_id' => 'required| exists:city,id',
            'area_id' => 'required| exists:city_area,id',
            'logistic_id' => 'nullable | exists:logistics,id',
            'branch_name' => 'required_unless:logistic_id,null',
            'delivery_by' => 'nullable|exists:users,id',

            // Billing Address fields (optional for updates)
            'billing_customer_name' => 'nullable|string|max:255',
            'billing_country_id' => 'nullable|exists:city,id',
            'billing_state_zone_id' => 'nullable|exists:city_area,id',
            'billing_city' => 'nullable|string|max:255',
            'billing_postal_code' => 'nullable|string|max:20',
            'billing_full_address' => 'nullable|string',

            // Shipping Address fields (optional for updates)
            'use_billing_as_shipping' => 'boolean',
            'shipping_customer_name' => 'nullable|string|max:255',
            'shipping_country_id' => 'nullable|exists:city,id',
            'shipping_state_zone_id' => 'nullable|exists:city_area,id',
            'shipping_city' => 'nullable|string|max:255',
            'shipping_postal_code' => 'nullable|string|max:20',
            'shipping_full_address' => 'nullable|string',

            // Delivery options
            'delivery_option' => 'nullable|in:collect_from_warehouse,deliver_asap,deliver_future_date',
            'delivery_date' => 'nullable|date|after:today',

            // Payment mode
            'payment_mode' => 'nullable|in:credit_account,master_card',

            // Shipping type
            'shipping_type' => 'nullable|in:flat_rate,local_pickup',
            'shipping_fee' => 'nullable|numeric|min:0',
        ]);
        try {
            DB::transaction(function () use ($request, &$id) {
                $store_id = $request->input('store_id', Store::where('default', true)->first()->id);

                // create or update user based on phone number
                $user = User::findOrFail($request->customer_id);
                $user->update(
                    [
                        'phone' => $request->customer_phone,
                        'name' => $request->customer_name ?? $request->customer_phone,
                        'phone2' => $request->customer_phone2,
                        // 'address_id' => $address->id,

                        // random string as password
                        // 'password' => bcrypt(Str::random(5)),
                    ]
                );
                $id = $order = Order::findOrFail($id);

                $oldOrderItemDetails = Functions::getProductQtyArrayFromOrder($order->id);

                // Handle billing address update
                $billingAddress = null;
                if ($request->filled('billing_customer_name')) {
                    $billingAddressData = [
                        'customer_name' => $request->billing_customer_name,
                        'country_id' => $request->billing_country_id,
                        'state_zone_id' => $request->billing_state_zone_id,
                        'city' => $request->billing_city,
                        'postal_code' => $request->billing_postal_code,
                        'full_address' => $request->billing_full_address,
                        'nearest' => $request->customer_nearest ?? '',
                        'type' => 'billing',
                    ];

                    if ($order->billing_address_id) {
                        $billingAddress = Address::find($order->billing_address_id);
                        $billingAddress->update($billingAddressData);
                    } else {
                        $billingAddress = Address::create($billingAddressData);
                    }
                }

                // Handle shipping address update
                $shippingAddress = null;
                if ($request->use_billing_as_shipping && $billingAddress) {
                    // Create/update shipping address as copy of billing
                    $shippingAddressData = [
                        'customer_name' => $request->billing_customer_name,
                        'country_id' => $request->billing_country_id,
                        'state_zone_id' => $request->billing_state_zone_id,
                        'city' => $request->billing_city,
                        'postal_code' => $request->billing_postal_code,
                        'full_address' => $request->billing_full_address,
                        'nearest' => $request->customer_nearest ?? '',
                        'type' => 'shipping',
                    ];

                    if ($order->shipping_address_id) {
                        $shippingAddress = Address::find($order->shipping_address_id);
                        $shippingAddress->update($shippingAddressData);
                    } else {
                        $shippingAddress = Address::create($shippingAddressData);
                    }
                } elseif ($request->filled('shipping_customer_name')) {
                    // Update separate shipping address
                    $shippingAddressData = [
                        'customer_name' => $request->shipping_customer_name,
                        'country_id' => $request->shipping_country_id,
                        'state_zone_id' => $request->shipping_state_zone_id,
                        'city' => $request->shipping_city,
                        'postal_code' => $request->shipping_postal_code,
                        'full_address' => $request->shipping_full_address,
                        'nearest' => $request->customer_nearest ?? '',
                        'type' => 'shipping',
                    ];

                    if ($order->shipping_address_id) {
                        $shippingAddress = Address::find($order->shipping_address_id);
                        $shippingAddress->update($shippingAddressData);
                    } else {
                        $shippingAddress = Address::create($shippingAddressData);
                    }
                }

                // Handle legacy address for backward compatibility
                $address = Address::find($order->address_id);
                $addressData = [
                    'country_id' => $request->city_id,
                    'state_zone_id' => $request->area_id,
                    'full_address' => $request->customer_address ?? $request->billing_full_address,
                    'nearest' => $request->customer_nearest ?? '',
                ];
                if ($address) {
                    $address->update($addressData);
                } else {
                    $address = Address::create($addressData);
                }


                $updateData = [
                    'user_id' => $user->id,
                    'store_id' => $store_id,
                    'total_amount' => $request->amount - ($request->discount ?: 0),
                    'discount_amount' => $request->discount ?: 0,
                    'delivery_charge' => $request->delivery_charge,
                    'payment_method' => $request->payment_method,
                    'notes' => $request->notes,
                    'city_id' => $request->city_id,
                    'area_id' => $request->area_id,
                    'address_id' => $order->address_id ?? $address->id,
                    'expected_delivery' => $request->expected_delivery ?? Carbon::now(),
                    'branch_name' => $request->branch_name ?? null,
                    'last_updated_by' => Auth::id(),
                    'attributes' => $order->attributes ?? [],
                ];

                // Update new billing/shipping fields if provided
                if ($billingAddress) {
                    $updateData['billing_address_id'] = $billingAddress->id;
                }
                if ($shippingAddress) {
                    $updateData['shipping_address_id'] = $shippingAddress->id;
                }
                if ($request->filled('delivery_option')) {
                    $updateData['delivery_option'] = $request->delivery_option;
                }
                if ($request->filled('delivery_date') && $request->delivery_option === 'deliver_future_date') {
                    $updateData['delivery_date'] = Carbon::parse($request->delivery_date);
                }
                if ($request->filled('payment_mode')) {
                    $updateData['payment_mode'] = $request->payment_mode;
                }
                if ($request->filled('shipping_type')) {
                    $updateData['shipping_type'] = $request->shipping_type;
                }
                if ($request->filled('shipping_fee') && $request->shipping_type === 'flat_rate') {
                    $updateData['shipping_fee'] = $request->shipping_fee;
                } elseif ($request->shipping_type === 'local_pickup') {
                    $updateData['shipping_fee'] = 0;
                }
                $updateData['attributes']['delivery_instruction'] = $request->delivery_instruction ?? '';


                if (
                    $order->logistic_id != $request->logistic_id || $order->delivery_by != $request->delivery_by
                ) {
                    if ($order->delivery_by != $request->delivery_by) {
                        $updateData['delivery_by'] = $request->delivery_by;
                        $updateData['logistic_id'] = null;
                    } elseif ($order->logistic_id != $request->logistic_id) {
                        $logistic = Logistic::find($request->logistic_id);
                        if ($logistic) {
                            $updateData['delivery_by'] = $logistic->user_id;
                            $updateData['logistic_id'] = $request->logistic_id;
                        }
                    }
                    $auto_pickup = (Option::where('key', 'auto_pickup')->first()?->value ?? 1) != 0;
                    $updateData['status_id'] = $auto_pickup ? StatusEnum::ORDER_PICK_UP : $order->status_id;

                    //track order
                    OrderTrack::updateOrCreate([
                        'order_id' => $order->id,
                        'status_id' => $updateData['status_id'],
                    ], [
                        'change_status_by' => Auth::id()
                    ]);
                }
                $order->update($updateData);

                $orderItemIds = [];
                foreach ($request->order_items as $product) {

                    // if new custom item detected
                    if ($product['id'] == 0) {
                        $itm = $order->order_items()->create(
                            [
                                'product_id' => 0,
                                'item_name' => $product['name'],
                                'quantity' => $product['quantity'],
                                'unit_price' => $product['sell_price'],
                                'cost_per_item' => $product['cost_per_item'] ?? null,
                            ]
                        );
                        $orderItemIds[] = $itm->id;
                        continue;
                    }

                    // existing custom item update
                    if ($product['product_id'] == 0) {

                        $itm = $order->order_items()->updateOrCreate(
                            [
                                'id' => $product['id'],
                                'product_id' => 0,
                            ],
                            [
                                'item_name' => $product['name'],
                                'quantity' => $product['quantity'],
                                'unit_price' => $product['sell_price'],
                                'cost_per_item' => $product['cost_per_item'] ?? null,
                            ]
                        );

                        $orderItemIds[] = $itm->id;
                        continue;
                    }

                    $tempProduct = Product::with('parent')->find($product['id']);
                    if ($tempProduct && $order->status_id != StatusEnum::DELIVERED) {

                        $temp = $product['quantity'] - ($oldOrderItemDetails[$product['id']] ?? 0);

                        // adjusting stock
                        if (($order['attributes']['stock_status'] ?? 'deducted') == 'deducted') {
                            $tempProduct->stock -= $temp;
                        }


                        //dd($tempProduct->name,[$tempProduct->id,$temp, $tempProduct->stock]);

                        $itm = $order->order_items()->updateOrCreate(
                            [
                                'product_id' => $tempProduct->id,
                            ],
                            [
                                'item_name' => $tempProduct->parent ? $tempProduct?->parent?->sku . ' ' . $tempProduct?->parent?->name . '/' . $tempProduct->name : $tempProduct->sku . ' ' . $tempProduct->name,
                                'quantity' => $product['quantity'],
                                'unit_price' => $tempProduct->sell_price,
                                'cost_per_item' => $tempProduct->cost_per_item,
                            ]
                        );
                        if ($itm) {
                            $orderItemIds[] = $itm->id;

                            $tempProduct->save();
                            unset($oldOrderItemDetails[$tempProduct->id]);
                        }
                    }
                }

                // revert stock of deleted items
                foreach ($oldOrderItemDetails as $key => $value) {
                    if ($key == 0) {
                        continue;
                    }
                    $tempProduct = Product::find($key);
                    if ($tempProduct) {
                        $tempProduct->stock += $value;
                        $tempProduct->save();
                    }
                }
                $order->order_items()->whereNotIn('id', $orderItemIds)->delete();
            });

            if ($id) {
                return redirect()->route('orders.index', ['range_status' => 'all'])->with('success', 'Order updated.');
            } else {
                return redirect()->back()->with('error', 'Error while Updating Order.');
            }
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }


    public function show(string $id)
    {
        $order = Order::with([
            'customer.address',
            'address',
            'billingAddress.country:id,name',
            'billingAddress.stateZone:id,name',
            'shippingAddress.country:id,name',
            'shippingAddress.stateZone:id,name',
            'discount_usages',
            'store',
            'payments.user',
            'order_items.product' => function ($query) {
                $query->withTrashed();
            },
            'delivery_proof',
            'order_items.product.parent.image',
            'status',
            'comments.user',
            'track.status',
            'track.user:id,name',
            'order_items.product.image',
            'city:id,name',
            'area:id,name',
            'rider:id,name,phone',
            'followup:id as followup_id,order_id',
        ])
            ->findOrFail($id);
        if ((is_string($order?->branch_name) && strlen($order?->branch_name) == 36) || is_null($order?->branch_name)) {
            // searching and returning the proper name of the branch if id is given on branch name
            $logistic = Logistic::with('manage_logistic')->where('user_id', $order->delivery_by)->first();
            if ($logistic) {
                $branches = collect(($logistic->manage_logistic ?? $logistic)?->attributes['branches'] ?? []);
                $order->branch_name = $branches->where('id', $order->branch_name)->first()['name'] ?? 'UNKNOWN';
            }
        }


        return Inertia::render('Admin/Orders/Details', [
            'order' => $order,
            'logistics' => fn() => Logistic::select(['id', 'manage_logistic_id', 'user_id', 'attributes'])
                ->with(['user:id,name', 'manage_logistic'])->where(['status' => 1])->get(),
            'riders' => fn() => User::role('Rider')->where('status', 1)->get(),
        ]);
    }

    public function updateStatus(Request $request, string $id)
    {
        $order = Order::find($id);
        $order->status_id = $request->status;
        $order->save();
        if ($id == StatusEnum::RETURN_OFFICE) {
            Functions::revertCapturedOrderStock($order->id);
        }

        return redirect()->back()->with('success', 'Order status updated.');
    }

    public function assignRider(Request $request, string $id)
    {
        $order = Order::find($id);
        $order->delivery_by = $request->rider_id;
        $order->save();
        return redirect()->back()->with('success', 'Order' . $order->id . 'Assigned.');
    }

    public function single_label($id)
    {
        $order = Order::with(['customer.address', 'store'])->where('id', $id)->get();
        $defaultLabelStoreId = Option::where('key', 'default_label')->first()->value ?? "";
        return view('print.label', [
            'orders' => $order,
            'currency' => Option::where('key', 'currency')->first()->value ?? "Rs.",
            'print_product_label' => Option::where('key', 'print_product_label')->first()->value ?? false,
            'default_label' => Store::with('address')->find($defaultLabelStoreId)
        ]);
    }

    public function bulk_label(Request $request)
    {
        $subDomain = Functions::getSubdomain();

        $order_ids = $request->input('order_ids') ?? [];
        $filters = $request->input('filters') ?? [];
        $orders = Order::query()
            ->with([
                'rider',
                'city',
                'area',
                'customer.address',
                'store',
                'order_items.product' => function ($query) {
                    $query->withTrashed();
                },
                'order_items.product.parent:id,sku,name'
            ]);

        if ($order_ids) {
            $orders->whereIn(
                'id',
                $order_ids
            );
        } else {
            if (request()->has(['status'])) {
                switch (request('status')) {
                    case 'pending':
                        $orders->whereIn(
                            'status_id',
                            [
                                StatusEnum::CREATED,
                                StatusEnum::ORDER_PICK_UP,
                                StatusEnum::HOLD,
                                StatusEnum::RESCHEDULE
                            ]
                        );
                        break;
                    case 'delivered':
                        $orders->where('status_id', StatusEnum::DELIVERED);
                        break;
                    case 'returned':
                        $orders->where('status_id', StatusEnum::RETURNED);
                        break;
                    case 'unprocessed':
                        $orders->where('status_id', StatusEnum::CREATED)
                            ->whereNull('logistic_order_id');
                        break;
                    default:
                        $orders->whereIn('status_id', [StatusEnum::CREATED, StatusEnum::ORDER_PICK_UP]);
                        break;
                }
            }

            if (request()->has(['store_id'])) {
                $orders->where('store_id', request('store_id'));
            }

            $orders->whereDate('created_at', Carbon::today());
        }

        $defaultLabelStoreId = Option::where('key', 'default_label')->first()->value ?? "";

        foreach ((clone $orders)->get() as $order) {
            $order->timestamps = false;
            $order['attributes->printed'] = 1;
            $order->save();
        }


        return view('print.label_v1', [
            'orders' => $orders->get() ?? [],
            'currency' => Option::where('key', 'currency')->first()->value ?? "Rs.",
            'subdomain' => $subDomain,
            'print_product_label' => Option::where('key', 'print_product_label')->first()->value ?? false,
            'default_label' => Store::with('address')->find($defaultLabelStoreId)
        ]);
    }

    public function bulk_label_logistic(Request $request)
    {
        $request->validate([
            'rider_id' => 'required',
        ]);

        $id = $request->input('rider_id');
        $isLogisticPrint = $request->status == 'dispatched';
        $printType = $request->input('print', 'label');

        $logistic = Logistic::with('manage_logistic')->where('user_id', $id)->first();
        $logisticName = $logistic->manage_logistic->name;
        $logisticLogo = $logistic->manage_logistic->logo;

        $status_id = $isLogisticPrint ?
            StatusEnum::SENT_FOR_DELIVERY : StatusEnum::ORDER_PICK_UP;

        $filterDate = request('date');

        $orders = Order::query()
            ->with([
                'city',
                'area',
                'customer.address',
                'store',
                'order_items.product' => function ($query) {
                    $query->withTrashed();
                },
                'order_items.product.parent:id,sku,name,unit_weight'
            ])
            ->where(['status_id' => $status_id, 'delivery_by' => $id])
            ->whereHas('track', function ($query) use ($filterDate, $status_id) {
                if ($filterDate) {
                    $query->whereDate('updated_at', $filterDate)
                        ->where('status_id', $status_id);
                }
            });

        if ($isLogisticPrint) {
            $orders->whereNotNull('logistic_order_id');
        }


        $orderIds = $request->input('selectedOrders', []);
        if ($orderIds) {
            $orders->whereIn('id', $orderIds);
        } elseif (request()->has('dispatch_time')) {
            $orders->where('dispatch_time', request('dispatch_time'));
        }

        foreach ((clone $orders)->get() as $order) {
            $order->timestamps = false;
            $order['attributes->logistic_printed'] = 1;
            $order->save();
        }

        $subDomain = Functions::getSubdomain();

        $defaultLabelStoreId = Option::where('key', 'default_label')->first()->value ?? "";

        $options = \App\Models\Option::whereIn(
            'key',
            ['company_name', 'logo', 'color']
        )
            ->pluck('value', 'key');



        if ($printType == 'invoice') {
            return view('print.invoice', [
                'orders' => $orders->get() ?? [],
                'options' => $options,
                'currency' => Option::where('key', 'currency')->first()->value ?? "Rs.",
                'print_product_label' => Option::where('key', 'print_product_label')->first()->value ?? false,
                'default_label' => Store::with('address')->find($defaultLabelStoreId)
            ]);
        }


        // dd((new FileController)->getPngImageFromText('gbl'));

        if ($printType == 'label') {
            return view($isLogisticPrint ? 'print.logisticlabel' : 'print.label_v1', [
                'orders' => $orders->get() ?? [],
                'currency' => Option::where('key', 'currency')->first()->value ?? "Rs.",
                'subdomain' => $subDomain,
                'print_product_label' => Option::where('key', 'print_product_label_logistic')->first()->value ?? false,
                'default_label' => Store::with('address')->find($defaultLabelStoreId),
                'logisticName' => $logisticName ?? '',
                'logisticLogo' => $logisticLogo,
            ]);
        }

        return redirect()->back()
            ->with('error', 'Invalid print type selected.');
    }


    public function bulk_invoice(Request $request)
    {
        $order_ids = $request->input('order_ids') ?? [];
        $orders = Order::query()
            ->with([
                'city',
                'area',
                'customer.address',
                'store',
                'order_items.product' => function ($query) {
                    $query->withTrashed();
                },
                'order_items.product.parent:id,sku,name'
            ]);
        if ($order_ids) {
            $orders->whereIn(
                'id',
                $order_ids
            );
        } else {
            $orders->whereIn('status_id', [StatusEnum::CREATED, StatusEnum::ORDER_PICK_UP]);
        }

        $defaultLabelStoreId = Option::where('key', 'default_label')->first()->value ?? "";

        //        foreach ((clone $orders)->get() as $order) {
        //            $order->timestamps = false;
        //            $order['attributes->printed'] = 1;
        //            $order->save();
        //        }

        $options = \App\Models\Option::whereIn(
            'key',
            ['company_name', 'logo', 'color']
        )
            ->pluck('value', 'key');

        return view('print.invoice', [
            'orders' => $orders->get() ?? [],
            'options' => $options,
            'currency' => Option::where('key', 'currency')->first()->value ?? "Rs.",
            'print_product_label' => Option::where('key', 'print_product_label')->first()->value ?? false,
            'default_label' => Store::with('address')->find($defaultLabelStoreId)
        ]);
    }

    public function comment(Request $request, $id)
    {
        $request->validate([
            'tag' => 'in:comment,order,delivery',
            'comment' => 'required_if:tag,comment|string|nullable'
        ]);

        try {
            if ($request->tag == 'comment') {
                Comment::create([
                    'order_id' => $id,
                    'comment' => $request->comment,
                    'user_id' => Auth::id()
                ]);
                return redirect()->back()->with('success', 'Comment added.');
            } else {
                $order = Order::where('id', $id)->whereNull('logistic_order_id')->first();
                if (!$order) {
                    return redirect()->back()->with('error', 'Its already dispatched to logistic, you cannot update.');
                }
                if ($request->tag == 'order') {
                    $order->notes = $request->comment;
                } else {
                    $attr = $order->attributes ?? [];
                    $attr['delivery_instruction'] = $request->comment;
                    $order->attributes = $attr;
                }
                $order->save();
                return redirect()->back()->with('success', (
                    $request->tag == 'order' ? "Order notes" :
                    "Delivery Instruction") . " updated.");
            }
        } catch (Exception $exception) {
        }
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'order_items' => 'required| array',
            'order_items.*.product_id' => 'required|numeric',
            'order_items.*.quantity' => 'required|numeric|min:1|max:5',
            'customer_phone' => 'required|digits:10',
            'customer_phone2' => 'nullable|digits:10',
            'customer_email' => 'nullable|email',
            // 'customer_address' => 'required',
            'payment_method' => 'required|exists:payment_gateways,id',
            'area_id' => 'required| exists:city_area,id',
            'lead_source' => 'nullable|in:website,quickPurchase',
        ]);

        try {
            $order = null;
            $unfillfilled_order = [];
            DB::transaction(function () use ($request, &$order, &$unfillfilled_order) {
                $store_id = Option::where('key', 'default_store')->first()->value
                    ?? Store::where('default', true)->first()->id ?? null;
                if (!$store_id) {
                    throw ValidationException::withMessages(['store_id' => 'Store not found.']);
                }
                // create or update user based on phone number
                $user = User::where('phone', $request->customer_phone)->first();
                if ($user) {
                    if ($user->hasRole('Customer')) {
                        $user->update([
                            'name' => $request->customer_name ?? $request->customer_phone,
                            'phone2' => $request->customer_phone2,
                        ]);
                    }
                } else {

                    $user = User::create([
                        'name' => $request->customer_name ?? $request->customer_phone,
                        'phone' => $request->customer_phone,
                        'phone2' => $request->customer_phone2,
                        // 'email' => $request->customer_email,
                        // random string as password
                        'password' => bcrypt(Str::random(5)),
                    ]);
                    // set user a customer role
                    $user->assignRole('Customer');
                }

                // find order amount
                $total = 0;
                $delivery_charge = $this->deliveryChargeFromArea($request->area_id);

                $order_items = [];
                foreach ($request->order_items as $index => $item) {
                    $product = Product::with('parent:id,sku,name')->find($item['product_id']);

                    //check whether product stock is available or not
                    // and if backorder is not allowed
                    if ($product->stock < $item['quantity'] && $product->backorder == 0) {
                        $unfillfilled_order['order_items.' . $index] = 'error';
                        continue;
                    }
                    if ($product) {
                        $total += $product['sell_price'] * $item['quantity'];
                        $order_items[] = [
                            'product_id' => $product['id'],
                            'item_name' => $product->parent ? $product?->parent?->sku . ' ' . $product?->parent?->name . '/' . $product->name : $product->sku . ' ' . $product->name,
                            'quantity' => $item['quantity'],
                            'unit_price' => $product['sell_price'],
                            'cost_per_item' => $product['cost_per_item'],
                        ];
                    }
                }

                if (empty($order_items)) {
                    throw ValidationException::withMessages(
                        ['order_items' => 'Required products or quantity is not available.']
                    );
                }

                if (!empty($unfillfilled_order)) {
                    throw ValidationException::withMessages(
                        $unfillfilled_order
                    );
                }

                $city_id = Area::find($request->area_id)?->city_id;
                $addressData = [
                    'country_id' => $city_id,
                    'state_zone_id' => $request->area_id,
                    'full_address' => $request->customer_address,
                    'nearest' => $request->customer_nearest,
                ];
                $address = Address::updateOrCreate([
                    'country_id' => $city_id,
                    'state_zone_id' => $request->area_id,
                ], $addressData);

                $order = Order::create([
                    'user_id' => $user->id,
                    'store_id' => $store_id,
                    'total_amount' => $total,
                    'delivery_charge' => $delivery_charge,
                    'payment_method' => 'Cash',
                    'notes' => $request->notes,
                    'city_id' => $city_id,
                    'area_id' => $request->area_id,
                    'address_id' => $address->id,
                    'source' => $request->input('lead_source', 'website'),
                    'payment_status' => 'unpaid',
                    'pre_paid' => 0,
                    'attributes' => [
                        'stock_status' => 'free',
                    ],
                ]);

                // calculate core discount
                $discountResponse = (new DiscountApplyController)->coreCalulation(
                    $request->input('order_items', []),
                    $request->coupon_code,
                    $request->area_id
                );

                // save discount if any
                if (isset($discountResponse['applied_discounts']) && count($discountResponse['applied_discounts']) > 0) {
                    $revised_delivery_charge = $discountResponse['delivery_charge'];
                    foreach ($discountResponse['applied_discounts'] as $discount) {
                        if ($discount['type'] == 'free_delivery') {
                            $revised_delivery_charge = 0;
                        }
                        DiscountUsage::create([
                            'order_id' => $order->id,
                            'discount_id' => $discount['id'],
                            'user_id' => $user->id,
                            'metadata' => $discount
                        ]);
                    }
                    $order->delivery_charge = $revised_delivery_charge;
                    $order->total_amount = $discountResponse['original_total'] - $discountResponse['total_discount'];
                    $order->discount_amount = $discountResponse['total_discount'] ?? 0;
                    if ($revised_delivery_charge == 0) {
                        $order->total_amount += $discountResponse['delivery_charge'];
                    }
                    $order->save();
                }


                $order->order_items()->createMany($order_items);

                // reducing the stock
                Functions::captureOrderStock($order->id);

                OrderTrack::create([
                    'order_id' => $order->id,
                    'status_id' => StatusEnum::CREATED,
                    'change_status_by' => $user->id
                ]);
            });

            if ($order) {
                $real_order = Order::with(
                    'customer.address',
                    'order_items.product.parent:id,name',
                    'track',
                    'store',
                    'order_items.product.parent.image',
                    'order_items.product.image',
                    'city',
                    'area'
                )->findOrFail($order->id);


                // All users having permission: order_view
                $notifibleUsers = User::whereHas('roles.permissions', function ($query) {
                    $query->where('name', 'order_view')->where('status', 1);
                })
                    ->orWhereHas('roles', function ($query) {
                        $query->where('name', 'Admin');
                    })
                    ->get();

                Notification::send($notifibleUsers, new GeneralNotification([
                    'title' => ($request->customer_name ?? $request->customer_phone)
                        . " has placed order #{$order->id} from website.",
                    'cat' => 'website',
                    'url' => route('orders.details', $order->id, false)
                ]));


                // send email to customer and ack to subscribed employees
                $orderMarkup = $this->getOrderMarkup($order->id);

                if ($request->customer_email) {
                    $tenant = tenant()->domains->first();
                    $nameOnWebsite = Option::where('key', 'company_name')->first()?->value;
                    $company_name = $nameOnWebsite ?? $tenant?->company_name ?? 'OrderFlow';
                    $data = [
                        'email' => $request->customer_email,
                        'subject' => "Your order has been placed successfully.",
                        'body' => "
                        <p>Dear " . ($request->customer_name ?? $request->customer_phone) . ",</p>
                        <p>
                        Thank you for being part of {$company_name}. Your order has been placed successfully.</p>
                        <p>Your order details are as follows:</p>
                        " . $orderMarkup,
                    ];

                    SendDefaultEmailJob::dispatch($data);
                }

                $ackEmployees = Employee::where('order_email_website', 1)->pluck('user_id')->toArray();
                if (!empty($ackEmployees)) {

                    $ackUserEmails = User::whereIn('id', $ackEmployees)
                        ->where('status', 1)
                        ->whereNotNull('email_verified_at')
                        ->pluck('email')
                        ->toArray();

                    if (!empty($ackUserEmails)) {
                        $primaryEmail = $ackUserEmails[0];
                        $others = array_slice($ackUserEmails, 1);
                        $orderLink = route('orders.details', $order->id);

                        $data = [
                            'email' => $primaryEmail,
                            'bcc' => $others,
                            'subject' => "#{$order->id} - Order Received from website.",
                            'body' => "
                        <p>Click <a href='{$orderLink}'>here</a> to manage and process #{$order->id} order, its details are as follows:</p>" . $orderMarkup,
                        ];

                        SendDefaultEmailJob::dispatch($data);
                    }
                }

                // Process payment
                $regularPaymentMethod = PaymentGateway::with('manage_gateway')
                    ->where('status', '1')->find($request->payment_method);


                $prepaymentAmt = $regularPaymentMethod->auth['prepayment_amount'] ?? null;
                $payAmount = $prepaymentAmt > 0 ? $prepaymentAmt : $real_order->pending_amount;

                $payment_method_id = $prepaymentAmt > 0 ? $request->prepayment_method : $request->payment_method;

                $payment = (new PaymentManage())
                    ->setGateway($payment_method_id)
                    ->pay($real_order, $payAmount);

                if ($payment) {
                    return Inertia::render(
                        'Store/Payment',
                        [
                            'payment' => $payment
                        ]
                    );
                }
                return redirect()->route('payment.failed');
            } else {
                return redirect()->back()
                    ->with('error', 'order not created.');
            }
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    public function orderSuccess($tracking_number)
    {
        $order = Order::with(
            'customer.address',
            'order_items.product.parent:id,name',
            'track',
            'store',
            'order_items.product.parent.image',
            'order_items.product.image',
            'city',
            'area'
        )
            ->where('tracking_number', $tracking_number)->first();
        return Inertia::render(
            'Store/acknowledgement',
            [
                'order' => $order,
                'unfillfilled_order' => [],
            ]
        );
    }


    public function getDeliveryCharge(Request $request)
    {
        $request->validate([
            'area_id' => 'required| exists:city_area,id',
        ]);

        return self::deliveryChargeFromArea($request->area_id);
    }

    public static function deliveryChargeFromArea($area_id)
    {
        $res = Area::with([
            'area_group' => function ($query) {
                $query->select(['area_group.id', 'delivery_charge']);
            }
        ])->select(['id', 'name', 'city_id'])
            ->find($area_id);

        return $res->area_group->delivery_charge ??
            Option::where('key', 'default_delivery_charge')->first()->value ?? 0;
    }

    public function orderExistsToday(Request $request)
    {
        $request->validate([
            'phone' => 'required|digits:10',
        ]);

        $orders = Order::with('customer:id,name')
            ->whereDate('created_at', Carbon::today())
            ->whereHas('customer', function ($query) use ($request) {
                $query->where('phone', $request->phone);
            })
            ->select(['orders.id', 'orders.user_id', 'orders.total_amount', 'orders.delivery_charge'])
            ->withCount('order_items')
            ->get();

        return response()->json(['orders' => $orders, 'exists' => count($orders ?? [])]);
    }

    public function destroy(Request $request, $id)
    {
        $request->validate([
            'result' => ['required', 'in:yes'],
        ]);

        try {
            $order = Order::where('status_id', StatusEnum::CREATED)
                ->find($id);
            if (!$order) {
                return redirect()->route('orders.index')
                    ->with('error', 'Order can not be deleted.');
            }
            DB::transaction(function () use ($order) {
                // revert stock capture
                Functions::revertCapturedOrderStock($order->id);

                // remove order_items, order itself
                $order->order_items()->delete();
                $order->delete();

                return redirect()->route('orders.index')
                    ->with('success', 'Order deleted successfully.');
            });
        } catch (\Exception $e) {
            return redirect()->route('orders.index')
                ->with('error', 'Something\'s went wrong, please try again later.');
        }
    }

    public function redirectToPortal($id)
    {
        $order = Order::with('logistic.manage_logistic')->find($id);
        if ($order) {
            $logistic = $order->logistic;
            if ($logistic) {
                $manage_logistic = $logistic->manage_logistic;
                if ($manage_logistic) {
                    return redirect()->to($manage_logistic->tracking_url . $order->logistic_order_id);
                }
            }
        }
        return redirect()->back()->with('error', 'Something went wrong.');
    }


    public function payment(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'amount' => 'required|numeric',
            'payment_method' => 'required|in:cash,wallet,bank',
        ]);

        $order = Order::findOrFail($request->order_id);

        if ($order->logistic_order_id) {
            throw ValidationException::withMessages(['amount' => 'Cant update, order is dispatched to logistic.']);
        }
        // check for invalid or greater payment
        if ($order->receivable_amount < $request->amount) {
            throw ValidationException::withMessages(['amount' => 'Not a valid amount.']);
        }


        if ($order) {
            $order->payments()->create([
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'remarks' => $request->remarks ?? '',
                'user_id' => Auth::id(),
            ]);
            $order->pre_paid = $order->payments->sum('amount');
            $order->payment_status = ($order->pre_paid) ? ($order->pre_paid >= ($order->total_amount + $order->delivery_charge) ? 'paid' : 'partial') : 'unpaid';
            $order->save();
            return redirect()->back()->with('success', 'Payment added.');
        }
        return redirect()->back()->with('error', 'Order not found.');
    }

    private function getOrderMarkup($orderID)
    {

        $details = Order::with(
            'customer.address',
            'order_items.product.parent:id,name',
            'track',
            'store',
            'order_items.product.parent.image',
            'order_items.product.image',
            'city',
            'area'
        )
            ->where('id', $orderID)->first();

        $orderMarkup = "<table
            style='
                width: 100%;
                margin: auto;
                background-color: #fff;
            '
        >
            <thead>
                
            </thead>
            <tbody>
                <tr>
                    <td
                        colspan='2'
                        style='
                            border: solid 1px #ddd;
                            padding: 15px;
                            border-radius: 4px;
                            background-color: #f9f9f9;
                        '
                    >
                    <p
                            style='
                                font-size: 14px;
                                margin: 0 0 8px;
                                color: #322f31;
                            '
                        >
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Order Date:</span
                            >
                            {$details->created_at}
                        </p>
                        <p
                            style='
                                font-size: 14px;
                                margin: 0 0 8px;
                                color: #322f31;
                            '
                        >
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Order Tracking:</span
                            >
                            <a
                                href='" . route('track.order', ['tracking_number' => $details->tracking_number]) . "'
                                style='color: #009bdf; text-decoration: none'
                                target='_blank'
                                > $details->tracking_number </a>
                        </p>
                        <p
                            style='
                                font-size: 14px;
                                margin: 0 0 8px;
                                color: #322f31;
                            '
                        >
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Full Name:</span
                            >
                            {$details->customer?->name}
                        </p>
                        <p
                            style='
                                font-size: 14px;
                                margin: 0 0 8px;
                                color: #322f31;
                            '
                        >
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Email:</span
                            >
                            <a
                                href='mailto:{$details->customer?->email}'
                                style='color: #009bdf; text-decoration: none'
                                target='_blank'
                                >
                                {$details->customer?->email}
                            </a>
                        </p>
                        <p
                            style='
                                font-size: 14px;
                                margin: 0 0 8px;
                                color: #322f31;
                            '
                        >
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Contact:</span
                            >
                            {$details->customer?->phone} / {$details->customer?->phone2}
                        </p>
                        <p style='font-size: 14px; margin: 0; color: #322f31'>
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Ship To:</span>
                                {$details?->city?->name}, {$details?->area?->name} <br />" .
            ($details?->address?->address_as_string ??
                $details?->customer?->address?->address_as_string) . "</p>
                    </td>
                </tr>
                <tr>
                    <td colspan='2' style='padding: 20px 0'>
                        <h3
                            style='
                                margin: 0 0 10px;
                                font-size: 18px;
                                color: #f36f21;
                            '
                        >
                            Order Items
                        </h3>
                        <table style='width: 100%; border-collapse: collapse'>";

        foreach ($details->order_items as $item) {
            $orderMarkup .= "
                            <tr>
                                <td style='width: 50px'>
                                    <img
                                        src='" . ($item->product?->parent?->image?->image ?? $item->product?->image?->image ?? '#') . "'
                                        alt='{$item->item_name}'
                                        style='
                                            width: 45px;
                                            height: 45px;
                                            border: solid 1px #ddd;
                                            border-radius: 4px;
                                        '
                                    />
                                </td>
                                <td style='padding-left: 8px; color: #322f31'>
                                    <p style='margin: 0; font-size: 14px'>
                                        {$item->item_name}
                                    </p>
                                    <p style='margin: 4px 0 0; font-size: 12px'>
                                        Qty: <strong>{$item->quantity}</strong>
                                    </p>
                                </td>
                            </tr>";
        }


        $orderMarkup .= "</table>
                    </td>
                </tr>
                <tr>
                    <td
                        colspan='2'
                        style='
                            border: solid 1px #ddd;
                            padding: 15px;
                            border-radius: 4px;
                            background-color: #f9f9f9;
                        '
                    >
                        <p
                            style='
                                font-size: 14px;
                                margin: 0 0 8px;
                                color: #322f31;
                            '
                        >
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Sub-total:</span
                            >
                            Rs. {$details->total_amount}
                        </p>
                        <p
                            style='
                                font-size: 14px;
                                margin: 0 0 8px;
                                color: #322f31;
                            '
                        >
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Delivery Fee:</span
                            >
                            Rs. {$details->delivery_charge}
                        </p>
                        <p
                            style='
                                font-size: 14px;
                                margin: 0 0 8px;
                                color: #322f31;
                            '
                        >
                            <span
                                style='
                                    font-weight: bold;
                                    display: inline-block;
                                    min-width: 140px;
                                '
                                >Total:</span
                            >
                            <span style='color: green; font-weight: bold'
                                >
                                Rs. " . ($details->total_amount + $details->delivery_charge) . "
                                </span
                            >
                            <span> / {$details->payment_method} {$details->payment_status} </span>
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>";

        return $orderMarkup;
    }
}
