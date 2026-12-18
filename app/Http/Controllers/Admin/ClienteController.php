<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClienteVendedor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ClienteController extends Controller
{
    private const EXPORT_FIELDS = [
        'RIF',
        'NOMBRE',
        'CODCLI',
        'TELEFONO',
        'CELULAR',
        'EMAIL',
        'DIRECCION',
        'DIRECCION2',
        'CONTACTO',
        'CEDULA',
        'NIT',
        'DESZONA',
        'OBSERV',
        'ACTIVO',
        'CLIAGERET',
    ];

    public function index(Request $request)
    {
        $clientes = $this->filteredClients($request)
            ->orderBy('NOMBRE')
            ->orderBy('RIF')
            ->paginate(25)
            ->withQueryString();

        $rifList = $clientes->getCollection()->pluck('RIF')->filter()->all();
        if ($rifList) {
            $asociaciones = ClienteVendedor::with('vendedor.user')
                ->whereIn('rif', $rifList)
                ->get()
                ->groupBy(function ($asociacion) {
                    return strtoupper(trim($asociacion->rif));
                });

            $clientes->getCollection()->each(function ($cliente) use ($asociaciones) {
                $rifKey = strtoupper(trim((string) $cliente->RIF));
                $cliente->vendedores_asociados = collect($asociaciones->get($rifKey, collect()))
                    ->map(function ($asociacion) {
                        $usuario = optional(optional($asociacion->vendedor)->user);
                        $nombre = trim(($usuario->name ?? '') . ' ' . ($usuario->last_name ?? ''));

                        return [
                            'nombre' => $nombre !== '' ? $nombre : $asociacion->email_vendedor,
                            'email' => $asociacion->email_vendedor,
                        ];
                    });
            });

            $latestPhotoIds = DB::connection('company')->table('pedidos')
                ->selectRaw('MAX(id)')
                ->whereIn('rif', $rifList)
                ->whereNotNull('rif_foto')
                ->where('rif_foto', '<>', '')
                ->groupBy('rif');
            $rifPhotos = DB::connection('company')->table('pedidos')
                ->whereIn('id', $latestPhotoIds)
                ->get(['rif', 'rif_foto'])
                ->keyBy(function ($pedido) {
                    return strtoupper(trim($pedido->rif));
                });

            $clientes->getCollection()->each(function ($cliente) use ($rifPhotos) {
                $rifKey = strtoupper(trim((string) $cliente->RIF));
                $cliente->rif_foto = optional($rifPhotos->get($rifKey))->rif_foto;
            });
        }

        return view('admin.clientes.index', compact('clientes'));
    }

    public function create()
    {
        $zonas = $this->zoneNames();

        return view('admin.clientes.create', compact('zonas'));
    }

    public function createFromOrder(int $pedidoId)
    {
        $pedido = DB::connection('company')->table('pedidos')
            ->where('id', $pedidoId)
            ->first(['id', 'descripcion', 'rif', 'telefono', 'email', 'cliageret', 'rif_foto']);

        abort_unless($pedido, 404);

        $rif = strtoupper(trim((string) $pedido->rif));
        abort_if($rif === '', 404);

        $clienteExistente = DB::connection('company')->table('CLIENTE')
            ->whereRaw('UPPER(TRIM(RIF)) = ?', [$rif])
            ->first(['RIF']);

        if ($clienteExistente) {
            return redirect()->route('admin.clientes.edit', $clienteExistente->RIF);
        }

        $cliente = (object) [
            'NOMBRE' => $pedido->descripcion,
            'RIF' => $rif,
            'TELEFONO' => $pedido->telefono,
            'EMAIL' => $pedido->email,
            'CLIAGERET' => $pedido->cliageret ?? 0,
        ];
        $zonas = $this->zoneNames();
        $fromOrder = true;

        return view('admin.clientes.create', compact('cliente', 'zonas', 'fromOrder', 'pedido'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedProfile($request);
        $rif = strtoupper(trim($data['RIF']));

        if (DB::connection('company')->table('CLIENTE')->where('RIF', $rif)->exists()) {
            return back()->withInput()->withErrors(['RIF' => 'Ya existe un cliente con este RIF.']);
        }

        unset($data['RIF']);
        $data['RIF'] = $rif;
        $data['ACTIVO'] = $data['ACTIVO'] ?? 1;
        $data['CLIAGERET'] = $data['CLIAGERET'] ?? 0;
        $data['CODCLI'] = isset($data['CODCLI']) ? trim($data['CODCLI']) : null;

        DB::connection('company')->table('CLIENTE')->insert($data);

        return redirect()->route('admin.clientes.index')->with('success', 'Cliente creado correctamente.');
    }

    public function edit(string $rif)
    {
        $connection = DB::connection('company');
        $cliente = $connection->table('CLIENTE')->where('RIF', $rif)->first();

        abort_unless($cliente, 404);

        $zonas = $this->zoneNames($cliente->DESZONA);
        $rifFoto = $connection->table('pedidos')
            ->where('rif', $rif)
            ->whereNotNull('rif_foto')
            ->where('rif_foto', '<>', '')
            ->orderByDesc('id')
            ->value('rif_foto');

        return view('admin.clientes.edit', compact('cliente', 'zonas', 'rifFoto'));
    }

    public function update(Request $request, string $rif)
    {
        $cliente = DB::connection('company')->table('CLIENTE')->where('RIF', $rif)->first();
        abort_unless($cliente, 404);

        $data = $this->validatedProfile($request, $cliente->DESZONA);
        $nuevoRif = strtoupper(trim($data['RIF']));
        $rifActual = (string) $cliente->RIF;

        if ($nuevoRif !== $rifActual
            && DB::connection('company')->table('CLIENTE')
                ->where('RIF', $nuevoRif)
                ->where('RIF', '<>', $rifActual)
                ->exists()) {
            return back()->withInput()->withErrors(['RIF' => 'Ya existe un cliente con este RIF.']);
        }

        unset($data['CODCLI']);
        $data['RIF'] = $nuevoRif;

        DB::connection('company')->transaction(function () use ($rifActual, $nuevoRif, $data) {
            $connection = DB::connection('company');

            if ($nuevoRif !== $rifActual) {
                $connection->table('pedidos')->where('rif', $rifActual)->update(['rif' => $nuevoRif]);
                $connection->table('cliente_vendedor')->where('rif', $rifActual)->update(['rif' => $nuevoRif]);
                $connection->table('cliventa')->where('RIF', $rifActual)->update(['RIF' => $nuevoRif]);
                $connection->table('logistica_cajas')->where('cliente_rif', $rifActual)->update(['cliente_rif' => $nuevoRif]);
            }

            $connection->table('CLIENTE')->where('RIF', $rifActual)->update($data);
        });

        return redirect()->route('admin.clientes.index')->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(string $rif)
    {
        $connection = DB::connection('company');
        $cliente = $connection->table('CLIENTE')->where('RIF', $rif)->first();

        abort_unless($cliente, 404);

        $tienePedidos = $connection->table('pedidos')->where('rif', $rif)->exists();
        $tieneVentas = !empty($cliente->CODCLI)
            && $connection->table('ventas')->where('CODCLI', $cliente->CODCLI)->exists();
        $tieneMovimientos = !empty($cliente->CODCLI)
            && $connection->table('moviventas')->where('CODCLI', $cliente->CODCLI)->exists();
        $tieneAsociaciones = $connection->table('cliente_vendedor')->where('rif', $rif)->exists();
        $tieneVentasHistoricas = $connection->table('cliventa')->where('RIF', $rif)->exists();
        $tieneCajas = $connection->table('logistica_cajas')->where('cliente_rif', $rif)->exists();

        if ($tienePedidos || $tieneVentas || $tieneMovimientos || $tieneAsociaciones || $tieneVentasHistoricas || $tieneCajas) {
            return back()->with('error', 'No se puede eliminar el cliente porque tiene pedidos, ventas, cajas o asociaciones registradas.');
        }

        $connection->table('CLIENTE')->where('RIF', $rif)->delete();

        return redirect()->route('admin.clientes.index')->with('success', 'Cliente eliminado correctamente.');
    }

    public function export(Request $request)
    {
        $query = $this->filteredClients($request)
            ->select(self::EXPORT_FIELDS)
            ->orderBy('NOMBRE')
            ->orderBy('RIF');

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, self::EXPORT_FIELDS);

            foreach ($query->cursor() as $cliente) {
                $row = [];
                foreach (self::EXPORT_FIELDS as $field) {
                    $value = (string) ($cliente->{$field} ?? '');
                    $row[] = preg_match('/^\s*[=+\-@]/u', $value) ? "'" . $value : $value;
                }
                fputcsv($output, $row);
            }

            fclose($output);
        }, 'clientes.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredClients(Request $request)
    {
        $query = DB::connection('company')->table('CLIENTE');
        $search = trim((string) $request->input('search', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                foreach (['NOMBRE', 'RIF', 'CODCLI', 'TELEFONO', 'EMAIL'] as $column) {
                    $builder->orWhere($column, 'like', '%' . $search . '%');
                }
            });
        }

        return $query;
    }

    private function validatedProfile(Request $request, ?string $currentZone = null): array
    {
        $rules = [
            'NOMBRE' => 'required|string|min:2|max:200',
            'RIF' => 'required|string|max:15',
            'CODCLI' => 'nullable|string|max:8',
            'TELEFONO' => 'nullable|string|max:15',
            'CELULAR' => 'nullable|string|max:15',
            'EMAIL' => 'nullable|email|max:50',
            'DIRECCION' => 'nullable|string|max:200',
            'DIRECCION2' => 'nullable|string|max:50',
            'CONTACTO' => 'nullable|string|max:50',
            'CEDULA' => 'nullable|string|max:10',
            'NIT' => 'nullable|string|max:15',
            'DESZONA' => ['nullable', 'string', 'max:100', Rule::in($this->zoneNames($currentZone)->all())],
            'OBSERV' => 'nullable|string|max:100',
            'ACTIVO' => 'required|boolean',
            'CLIAGERET' => 'required|boolean',
        ];

        return $request->validate($rules);
    }

    private function zoneNames(?string $currentZone = null)
    {
        $zonas = DB::connection('company')->table('zonas')
            ->orderBy('nombre')
            ->pluck('nombre');

        if ($currentZone && !$zonas->contains($currentZone)) {
            $zonas->prepend($currentZone);
        }

        return $zonas->values();
    }
}
