<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderClient;
use App\Models\OrderInven;
use App\Models\Pedido;
use App\Models\Vendedor;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless(
            Auth::check() && Auth::user()->hasRole(['admin', 'admin_pedidos', 'gerente']),
            403
        );

        $validated = $request->validate([
            'q' => 'required|string|min:2|max:80',
        ]);
        $term = trim($validated['q']);

        if (mb_strlen($term) < 2) {
            return response()->json(['groups' => []]);
        }

        $escapedTerm = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
        $like = '%'.$escapedTerm.'%';
        $prefix = $escapedTerm.'%';
        $groups = [];

        $sellerUsers = User::query()
            ->where('company_id', Auth::user()->company_id)
            ->where(function ($query) use ($like) {
                $query->where('name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('document', 'like', $like);
            })
            ->limit(10)
            ->get(['email', 'name', 'last_name']);

        $sellerEmails = $sellerUsers->pluck('email')->filter()->all();
        $sellers = Vendedor::query()
            ->select('id', 'codigo', 'email')
            ->where(function ($query) use ($like, $sellerEmails) {
                $query->where('codigo', 'like', $like)
                    ->orWhere('email', 'like', $like);

                if ($sellerEmails) {
                    $query->orWhereIn('email', $sellerEmails);
                }
            })
            ->orderBy('codigo')
            ->limit(5)
            ->get();

        if ($sellers->isNotEmpty()) {
            $usersByEmail = $sellerUsers->keyBy(function ($user) {
                return strtolower((string) $user->email);
            });

            $groups[] = [
                'label' => 'Vendedores',
                'items' => $sellers->map(function ($seller) use ($usersByEmail) {
                    $user = $usersByEmail->get(strtolower((string) $seller->email));
                    $name = $user ? trim($user->name.' '.$user->last_name) : '';
                    $title = $name ?: ($seller->codigo ?: $seller->email);

                    return [
                        'title' => $title,
                        'subtitle' => 'Código: '.($seller->codigo ?: '—').' · '.$seller->email,
                        'icon' => 'fa-user-tie',
                        'actions' => [
                            [
                                'label' => 'Editar',
                                'url' => route('vendedores.edit', $seller->id),
                                'icon' => 'fa-pen',
                            ],
                            [
                                'label' => 'Análisis',
                                'url' => route('admin.reportes.vendedores.analisis', ['vendedor_id' => $seller->id]),
                                'icon' => 'fa-chart-line',
                            ],
                            [
                                'label' => 'Estado de cuenta',
                                'url' => route('comisiones.estado_cuenta_vendedor', urlencode((string) $seller->email)),
                                'icon' => 'fa-file-invoice-dollar',
                            ],
                            [
                                'label' => 'Pagos registrados',
                                'url' => route('pagos.index', ['vendedor' => $seller->email]),
                                'icon' => 'fa-money-check-alt',
                            ],
                        ],
                    ];
                })->values(),
            ];
        }

        $clients = OrderClient::query()
            ->select('NOMBRE', 'RIF', 'CODCLI')
            ->where(function ($query) use ($like) {
                $query->where('NOMBRE', 'like', $like)
                    ->orWhere('RIF', 'like', $like)
                    ->orWhere('CODCLI', 'like', $like);
            })
            ->orderByRaw(
                'CASE WHEN NOMBRE LIKE ? OR RIF LIKE ? OR CODCLI LIKE ? THEN 0 ELSE 1 END',
                [$prefix, $prefix, $prefix]
            )
            ->orderBy('NOMBRE')
            ->limit(5)
            ->get();

        if ($clients->isNotEmpty()) {
            $groups[] = [
                'label' => 'Clientes',
                'items' => $clients->map(function ($client) {
                    return [
                        'title' => $client->NOMBRE ?: ($client->RIF ?: 'Cliente'),
                        'subtitle' => 'RIF: '.($client->RIF ?: '—').' · Código: '.($client->CODCLI ?: '—'),
                        'url' => route('admin.reportes.cliente.360', [
                            'cliente_id' => ($client->CODCLI ?: '').'|'.($client->RIF ?: ''),
                        ]),
                        'icon' => 'fa-address-card',
                        'actions' => [
                            [
                                'label' => 'Reporte 360',
                                'url' => route('admin.reportes.cliente.360', [
                                    'cliente_id' => ($client->CODCLI ?: '').'|'.($client->RIF ?: ''),
                                ]),
                                'icon' => 'fa-chart-pie',
                            ],
                            [
                                'label' => 'Pedidos',
                                'url' => route('admin.pedidos.gestion', ['cliente' => $client->NOMBRE]),
                                'icon' => 'fa-receipt',
                            ],
                            [
                                'label' => 'Pagos registrados',
                                'url' => route('pagos.index', ['search' => $client->NOMBRE]),
                                'icon' => 'fa-money-check-alt',
                            ],
                            [
                                'label' => 'Vendedor asignado',
                                'url' => route('cliente-vendedor.index', ['cliente' => $client->RIF]),
                                'icon' => 'fa-user-tie',
                            ],
                        ],
                    ];
                })->values(),
            ];
        }

        $products = OrderInven::query()
            ->select('CODIGO', 'DESCR')
            ->where(function ($query) use ($like) {
                $query->where('CODIGO', 'like', $like)
                    ->orWhere('DESCR', 'like', $like);
            })
            ->orderByRaw('CASE WHEN CODIGO LIKE ? OR DESCR LIKE ? THEN 0 ELSE 1 END', [$prefix, $prefix])
            ->orderBy('DESCR')
            ->limit(5)
            ->get();

        if ($products->isNotEmpty()) {
            $groups[] = [
                'label' => 'Inventario',
                'items' => $products->map(function ($product) {
                    return [
                        'title' => $product->DESCR,
                        'subtitle' => 'Código: '.$product->CODIGO,
                        'url' => route('order-inven.edit', $product->CODIGO),
                        'icon' => 'fa-boxes',
                    ];
                })->values(),
            ];
        }

        $orders = Pedido::query()
            ->select('id', 'referencia', 'descripcion', 'rif', 'seller_code', 'estatus')
            ->where(function ($query) use ($like) {
                $query->where('id', 'like', $like)
                    ->orWhere('referencia', 'like', $like)
                    ->orWhere('descripcion', 'like', $like)
                    ->orWhere('rif', 'like', $like)
                    ->orWhere('seller_code', 'like', $like)
                    ->orWhere('email', 'like', $like);
            })
            ->orderByRaw(
                'CASE WHEN id LIKE ? OR referencia LIKE ? OR descripcion LIKE ? OR rif LIKE ? OR seller_code LIKE ? OR email LIKE ? THEN 0 ELSE 1 END',
                [$prefix, $prefix, $prefix, $prefix, $prefix, $prefix]
            )
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        if ($orders->isNotEmpty()) {
            $groups[] = [
                'label' => 'Pedidos',
                'items' => $orders->map(function ($order) {
                    return [
                        'title' => 'Pedido #'.$order->id.($order->descripcion ? ' · '.$order->descripcion : ''),
                        'subtitle' => 'Estado: '.($order->estatus ?: 'Sin estado').($order->referencia ? ' · Ref. '.$order->referencia : ''),
                        'url' => route('admin.pedidos.gestion', ['nro' => $order->id]),
                        'icon' => 'fa-receipt',
                    ];
                })->values(),
            ];
        }

        return response()->json(['groups' => $groups]);
    }
}
