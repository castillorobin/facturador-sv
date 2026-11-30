<?php

namespace App\Services;

use App\Models\Dte;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class DteService
{
    /**
     * Factura Electrónica (01) - Versión 2 (fe-f-v2.json)
     */
    public function generarEstructura01(Dte $dte): array
    {
        $dte->load(['customer', 'items', 'company']);

        $cuerpoDocumento = $this->mapearItems($dte->items);

        $totalGravadaCalculada = 0;
        $totalIvaCalculado = 0;
        $totalExentaCalculada = 0;

        foreach ($cuerpoDocumento as $item) {
            $totalGravadaCalculada += $item['ventaGravada'];
            $totalIvaCalculado += $item['ivaItem'];
            $totalExentaCalculada += $item['ventaExenta'];
        }

        $totalPagar = round($totalGravadaCalculada + $totalExentaCalculada, 2);

        return [
            "identificacion" => [
                "version" => 2,
                "ambiente" => $dte->company->ambiente,
                "tipoDte" => "01",
                "numeroControl" => $dte->numero_control,
                "codigoGeneracion" => $dte->codigo_generacion,
                "tipoModelo" => (int) ($dte->tipo_modelo ?? 1),
                "tipoOperacion" => 1,
                "fecEmi" => $dte->fecha_emision->format('Y-m-d'),
                "horEmi" => $dte->fecha_emision->format('H:i:s'),
                "tipoMoneda" => "USD",
                "tipoContingencia" => null,
                "motivoContin" => null,
            ],
            "documentoRelacionado" => null,
            "emisor" => [
                "nit" => preg_replace('/[^0-9]/', '', $dte->company->nit),
                "nrc" => preg_replace('/[^0-9]/', '', $dte->company->nrc),
                "nombre" => $dte->company->nombre,
                "codActividad" => $dte->company->cod_actividad,
                "descActividad" => $dte->company->desc_actividad,
                "nombreComercial" => $dte->company->nombre_comercial,
                "direccion" => [
                    "departamento" => $dte->company->departamento ?? "02",
                    "municipio" => $dte->company->municipio ?? "15",
                    "distrito" => $dte->company->distrito ?? "10",
                    "complemento" => $dte->company->direccion_complemento,
                ],
                "telefono" => $dte->company->telefono,
                "correo" => $dte->company->email,
                "codEstable" => $dte->company->cod_estable ?? null,
                "codPuntoVenta" => $dte->company->cod_punto_venta ?? null,
            ],
            "receptor" => [
                "tipoDocumento" => $dte->customer->tipo_documento,
                "numDocumento" => preg_replace('/[^0-9A-Za-z]/', '', $dte->customer->num_documento),
                "nrc" => null,
                "nombre" => $dte->customer->nombre,
                "codActividad" => $dte->customer->cod_actividad ?: "41001",
                "descActividad" => $dte->customer->desc_actividad ?: "Otros",
                "direccion" => [
                    "departamento" => $dte->customer->departamento ?? "02",
                    "municipio" => $dte->customer->municipio ?? "15",
                    "distrito" => $dte->customer->distrito ?? "10",
                    "complemento" => $dte->customer->direccion_complemento ?? "Ciudad",
                ],
                "telefono" => $dte->customer->telefono ?? null,
                "correo" => $dte->customer->email ?? null,
            ],
            "otrosDocumentos" => null,
            "ventaTercero" => null,
            "cuerpoDocumento" => $cuerpoDocumento,
            "resumen" => [
                "totalNoSuj" => 0.0,
                "totalExenta" => round($totalExentaCalculada, 2),
                "totalGravada" => round($totalGravadaCalculada, 2),
                "subTotalVentas" => round($totalGravadaCalculada + $totalExentaCalculada, 2),
                "descuNoSuj" => 0.0,
                "descuExenta" => 0.0,
                "descuGravada" => 0.0,
                "porcentajeDescuento" => 0.0,
                "totalDescu" => 0.0,
                "subTotal" => round($totalGravadaCalculada + $totalExentaCalculada, 2),
                "ivaRete" => 0.0,
                "montoTotalOperacion" => $totalPagar,
                "totalNoGravado" => 0.0,
                "totalPagar" => $totalPagar,
                "totalLetras" => $this->numeroALetras($totalPagar),
                "totalIva" => round($totalIvaCalculado, 2),
                "saldoFavor" => 0.0,
                "condicionOperacion" => 1,
                "pagos" => [
                    [
                        "codigo" => "01",
                        "montoPago" => $totalPagar,
                        "referencia" => null,
                        "plazo" => null,
                        "periodo" => null,
                    ],
                ],
                "numPagoElectronico" => null,
                "tributos" => null,
                "observaciones" => null,
            ],
            "apendice" => null,
        ];
    }

    private function mapearItems($items): array
    {
        return $items->map(function ($item, $key) {
            $precioConIva = round((float) $item->precio_unitario, 2);
            $cantidad = (float) $item->cantidad;

            $ventaGravada = round($precioConIva * $cantidad, 2);
            $ivaItem = round(($ventaGravada / 1.13) * 0.13, 2);

            return [
                "numItem" => $key + 1,
                "tipoItem" => 1,
                "numeroDocumento" => null,
                "cantidad" => $cantidad,
                "codigo" => null,
                "codTributo" => null,
                "uniMedida" => 59,
                "descripcion" => mb_substr($item->descripcion, 0, 1500),
                "precioUni" => (float) $precioConIva,
                "montoDescu" => 0.0,
                "ventaNoSuj" => 0.0,
                "ventaExenta" => 0.0,
                "ventaGravada" => (float) $ventaGravada,
                "tributos" => null,
                "psv" => 0.0,
                "ivaItem" => (float) $ivaItem,
                "noGravado" => 0.0,
            ];
        })->toArray();
    }

    /**
     * Comprobante de Crédito Fiscal (03) - Versión 4 (fe-ccf-v4.json)
     */
    public function generarEstructura03(Dte $dte): array
    {
        $dte->load(['customer', 'items', 'company']);

        $cuerpoDocumento = $this->mapearItemsCCF($dte->items);

        $totalGravada = 0;
        foreach ($cuerpoDocumento as $item) {
            $totalGravada += $item['ventaGravada'];
        }

        $totalGravada = round($totalGravada, 2);

        // Retención 1% IVA si el cliente es Gran Contribuyente y monto >= $100
        $ivaRete = 0.00;
        if ($dte->customer->tipo === 'grande' && $totalGravada >= 100.00) {
            $ivaRete = round($totalGravada * 0.01, 2);
        }

        $totalIVA = round($totalGravada * 0.13, 2);
        $totalPagar = round(($totalGravada + $totalIVA) - $ivaRete, 2);

        return [
            "identificacion" => [
                "version" => 4,
                "ambiente" => $dte->company->ambiente,
                "tipoDte" => "03",
                "numeroControl" => $dte->numero_control,
                "codigoGeneracion" => $dte->codigo_generacion,
                "tipoModelo" => (int) ($dte->tipo_modelo ?? 1),
                "tipoOperacion" => 1,
                "fecEmi" => $dte->fecha_emision->format('Y-m-d'),
                "horEmi" => $dte->fecha_emision->format('H:i:s'),
                "tipoMoneda" => "USD",
                "tipoContingencia" => null,
                "motivoContin" => null,
            ],
            "documentoRelacionado" => null,
            "emisor" => [
                "nit" => preg_replace('/[^0-9]/', '', $dte->company->nit),
                "nrc" => preg_replace('/[^0-9]/', '', $dte->company->nrc),
                "nombre" => $dte->company->nombre,
                "codActividad" => $dte->company->cod_actividad,
                "descActividad" => $dte->company->desc_actividad,
                "nombreComercial" => $dte->company->nombre_comercial,
                "direccion" => [
                    "departamento" => $dte->company->departamento ?? "02",
                    "municipio" => $dte->company->municipio ?? "15",
                    "distrito" => $dte->company->distrito ?? "10",
                    "complemento" => $dte->company->direccion_complemento ?? "Dirección de Establecimiento",
                ],
                "telefono" => $dte->company->telefono,
                "correo" => $dte->company->email,
                "codEstable" => $dte->company->cod_estable ?? null,
                "codPuntoVenta" => $dte->company->cod_punto_venta ?? null,
            ],
            "receptor" => [
                "nit" => preg_replace('/[^0-9]/', '', $dte->customer->num_documento),
                "nrc" => preg_replace('/[^0-9]/', '', $dte->customer->nrc),
                "nombre" => $dte->customer->nombre,
                "nombreComercial" => $dte->customer->nombre_comercial ?? $dte->customer->nombre,
                "codActividad" => $dte->customer->cod_actividad,
                "descActividad" => $dte->customer->desc_actividad,
                "direccion" => [
                    "departamento" => $dte->customer->departamento ?? "02",
                    "municipio" => $dte->customer->municipio ?? "15",
                    "distrito" => $dte->customer->distrito ?? "10",
                    "complemento" => $dte->customer->direccion_complemento ?? "San Salvador",
                ],
                "telefono" => $dte->customer->telefono,
                "correo" => $dte->customer->email,
            ],
            "otrosDocumentos" => null,
            "ventaTercero" => null,
            "cuerpoDocumento" => $cuerpoDocumento,
            "resumen" => [
                "totalNoSuj" => 0.0,
                "totalExenta" => 0.0,
                "totalGravada" => $totalGravada,
                "subTotalVentas" => $totalGravada,
                "descuNoSuj" => 0.0,
                "descuExenta" => 0.0,
                "descuGravada" => 0.0,
                "porcentajeDescuento" => 0.0,
                "totalDescu" => 0.0,
                "subTotal" => $totalGravada,
                "ivaRete" => $ivaRete,
                "ivaPerci" => 0.0,
                "montoTotalOperacion" => round($totalGravada + $totalIVA, 2),
                "totalNoGravado" => 0.0,
                "totalPagar" => $totalPagar,
                "totalLetras" => $this->numeroALetras($totalPagar),
                "saldoFavor" => 0.0,
                "condicionOperacion" => 1,
                "pagos" => [
                    [
                        "codigo" => "01",
                        "montoPago" => $totalPagar,
                        "referencia" => null,
                        "plazo" => null,
                        "periodo" => null,
                    ],
                ],
                "numPagoElectronico" => null,
                "tributos" => [
                    [
                        "codigo" => "20",
                        "descripcion" => "Impuesto al Valor Agregado 13%",
                        "valor" => $totalIVA,
                    ],
                ],
                "observaciones" => null,
            ],
            "apendice" => null,
        ];
    }

    private function mapearItemsCCF($items): array
    {
        return $items->map(function ($item, $key) {
            $precioConIVA = (float) $item->precio_unitario;
            $cantidad = (float) $item->cantidad;

            $baseSinIVA = round($precioConIVA / 1.13, 2);
            $ventaGravada = round($baseSinIVA * $cantidad, 2);

            return [
                "numItem" => $key + 1,
                "tipoItem" => 1,
                "numeroDocumento" => null,
                "cantidad" => $cantidad,
                "codigo" => (string) $item->id,
                "codTributo" => null,
                "uniMedida" => 59,
                "descripcion" => mb_substr($item->descripcion, 0, 1500),
                "precioUni" => $baseSinIVA,
                "montoDescu" => 0.0,
                "ventaNoSuj" => 0.0,
                "ventaExenta" => 0.0,
                "ventaGravada" => $ventaGravada,
                "tributos" => ["20"],
                "psv" => 0.0,
                "noGravado" => 0.0,
            ];
        })->toArray();
    }

    /**
     * Nota de Crédito (05) - Versión 4 (fe-nc-v4.json)
     */
    public function generarEstructuraNotaCreditoManual(Dte $dteOriginal, array $items, float $totalNota): array
    {
        $dteOriginal->load(['company', 'customer']);
        $originalData = $dteOriginal->ruta_json && Storage::exists($dteOriginal->ruta_json)
            ? json_decode(Storage::get($dteOriginal->ruta_json), true)
            : [];

        $montoGravado = round($totalNota / 1.13, 2);
        $iva = round($totalNota - $montoGravado, 2);

        return [
            "identificacion" => [
                "version" => 4,
                "ambiente" => $dteOriginal->company->ambiente,
                "tipoDte" => "05",
                "numeroControl" => $this->generarNumeroControl("05"),
                "codigoGeneracion" => strtoupper((string) Str::uuid()),
                "tipoModelo" => 1,
                "tipoOperacion" => 1,
                "fecEmi" => date('Y-m-d'),
                "horEmi" => date('H:i:s'),
                "tipoMoneda" => "USD",
                "tipoContingencia" => null,
                "motivoContin" => null,
                "fusion" => null,
            ],
            "documentoRelacionado" => [
                [
                    "tipoDocumento" => "03",
                    "tipoGeneracion" => 2, // 2 = Electrónico en CAT-007 (o 1 si tu API/MH valida según esquema)
                    "numeroDocumento" => $dteOriginal->codigo_generacion,
                    "fechaEmision" => $dteOriginal->fecha_emision->format('Y-m-d'),
                ],
            ],
            "emisor" => [
                "nit" => $originalData['emisor']['nit'] ?? preg_replace('/[^0-9]/', '', $dteOriginal->company->nit),
                "nrc" => $originalData['emisor']['nrc'] ?? preg_replace('/[^0-9]/', '', $dteOriginal->company->nrc),
                "nombre" => $originalData['emisor']['nombre'] ?? $dteOriginal->company->nombre,
                "codActividad" => $originalData['emisor']['codActividad'] ?? $dteOriginal->company->cod_actividad,
                "descActividad" => $originalData['emisor']['descActividad'] ?? $dteOriginal->company->desc_actividad,
                "nombreComercial" => $originalData['emisor']['nombreComercial'] ?? $dteOriginal->company->nombre_comercial,
                "direccion" => [
                    "departamento" => $originalData['emisor']['direccion']['departamento'] ?? $dteOriginal->company->departamento,
                    "municipio" => $originalData['emisor']['direccion']['municipio'] ?? $dteOriginal->company->municipio,
                    "distrito" => $originalData['emisor']['direccion']['distrito'] ?? $dteOriginal->company->distrito ?? "10",
                    "complemento" => $originalData['emisor']['direccion']['complemento'] ?? $dteOriginal->company->direccion_complemento,
                ],
                "telefono" => $originalData['emisor']['telefono'] ?? $dteOriginal->company->telefono,
                "correo" => $originalData['emisor']['correo'] ?? $dteOriginal->company->email,
            ],
            "receptor" => [
                "nit" => $originalData['receptor']['nit'] ?? preg_replace('/[^0-9]/', '', $dteOriginal->customer->num_documento),
                "nrc" => $originalData['receptor']['nrc'] ?? preg_replace('/[^0-9]/', '', $dteOriginal->customer->nrc),
                "nombre" => $originalData['receptor']['nombre'] ?? $dteOriginal->customer->nombre,
                "nombreComercial" => $originalData['receptor']['nombreComercial'] ?? $dteOriginal->customer->nombre_comercial ?? $dteOriginal->customer->nombre,
                "codActividad" => $originalData['receptor']['codActividad'] ?? $dteOriginal->customer->cod_actividad,
                "descActividad" => $originalData['receptor']['descActividad'] ?? $dteOriginal->customer->desc_actividad,
                "direccion" => [
                    "departamento" => $originalData['receptor']['direccion']['departamento'] ?? $dteOriginal->customer->departamento,
                    "municipio" => $originalData['receptor']['direccion']['municipio'] ?? $dteOriginal->customer->municipio,
                    "distrito" => $originalData['receptor']['direccion']['distrito'] ?? $dteOriginal->customer->distrito ?? "10",
                    "complemento" => $originalData['receptor']['direccion']['complemento'] ?? $dteOriginal->customer->direccion_complemento,
                ],
                "telefono" => $originalData['receptor']['telefono'] ?? $dteOriginal->customer->telefono,
                "correo" => $originalData['receptor']['correo'] ?? $dteOriginal->customer->email,
            ],
            "ventaTercero" => null,
            "cuerpoDocumento" => array_map(function ($item) use ($dteOriginal) {
                $gravadaItem = round((float) $item['ventaGravada'], 2);
                $ivaItem = round($gravadaItem * 0.13, 2);

                return [
                    "numItem" => $item['numItem'],
                    "tipoItem" => $item['tipoItem'],
                    "numeroDocumento" => $dteOriginal->codigo_generacion,
                    "cantidad" => $item['cantidad'],
                    "codigo" => $item['codigo'],
                    "codTributo" => null,
                    "uniMedida" => 59,
                    "descripcion" => mb_substr($item['descripcion'], 0, 1500),
                    "precioUni" => $item['precioUni'],
                    "montoDescu" => 0.0,
                    "ventaNoSuj" => 0.0,
                    "ventaExenta" => 0.0,
                    "ventaGravada" => $gravadaItem,
                    "tributos" => ["20"],
                    "ivaPerci" => 0.0,
                    "totalIva" => $ivaItem,
                    "ivaRete" => 0.0,
                ];
            }, $items),
            "resumen" => [
                "totalNoSuj" => 0.0,
                "totalExenta" => 0.0,
                "totalGravada" => $montoGravado,
                "subTotalVentas" => $montoGravado,
                "descuNoSuj" => 0.0,
                "descuExenta" => 0.0,
                "descuGravada" => 0.0,
                "totalDescu" => 0.0,
                "ivaRete" => 0.0,
                "ivaPerci" => 0.0,
                "codigoRetencionMH" => null,
                "montoTotalOperacion" => round($totalNota, 2),
                "totalLetras" => $this->numeroALetras($totalNota),
                "condicionOperacion" => 2,
                "tributos" => [
                    [
                        "codigo" => "20",
                        "descripcion" => "Impuesto al Valor Agregado 13%",
                        "valor" => $iva,
                    ],
                ],
                "observaciones" => null,
            ],
            "apendice" => null,
        ];
    }

    /**
     * Factura de Sujeto Excluido (14) - Versión 2 (fe-fse-v2.json)
     */
    public function generarEstructura14(Dte $dte): array
    {
        $dte->load(['customer', 'details', 'company']);

        $docRaw = $dte->customer->num_documento;
        $soloNumeros = preg_replace('/[^0-9]/', '', $docRaw);
        $longitud = strlen($soloNumeros);

        if ($longitud >= 10) {
            $tipoDocHacienda = "36";
            $documentoExcluido = str_pad($soloNumeros, 14, '0', STR_PAD_LEFT);
        } else {
            $tipoDocHacienda = "13";
            $documentoExcluido = str_pad($soloNumeros, 9, '0', STR_PAD_LEFT);
        }

        $cuerpoDocumento = [];
        $totalCompra = 0;

        foreach ($dte->details as $index => $item) {
            $montoItem = round($item->precio_unitario * $item->cantidad, 2);
            $totalCompra += $montoItem;

            $cuerpoDocumento[] = [
                "numItem" => $index + 1,
                "tipoItem" => 1,
                "cantidad" => $item->cantidad,
                "codigo" => null,
                "uniMedida" => 59,
                "descripcion" => mb_substr($item->descripcion, 0, 1500),
                "precioUni" => round($item->precio_unitario, 2),
                "montoDescu" => 0.0,
                "compra" => $montoItem,
            ];
        }

        $rentaRetenida = round($totalCompra * 0.10, 2);
        $totalPagar = round($totalCompra - $rentaRetenida, 2);

        return [
            "identificacion" => [
                "version" => 2,
                "ambiente" => $dte->company->ambiente,
                "tipoDte" => "14",
                "numeroControl" => $dte->numero_control,
                "codigoGeneracion" => $dte->codigo_generacion,
                "tipoModelo" => (int) ($dte->tipo_modelo ?? 1),
                "tipoOperacion" => 1,
                "fecEmi" => $dte->fecha_emision->format('Y-m-d'),
                "horEmi" => $dte->fecha_emision->format('H:i:s'),
                "tipoMoneda" => "USD",
                "tipoContingencia" => null,
                "motivoContin" => null,
            ],
            "emisor" => [
                "nit" => preg_replace('/[^0-9]/', '', $dte->company->nit),
                "nrc" => preg_replace('/[^0-9]/', '', $dte->company->nrc),
                "nombre" => $dte->company->nombre,
                "codActividad" => $dte->company->cod_actividad ?? "96092",
                "descActividad" => $dte->company->desc_actividad ?? "Servicios n.c.p.",
                "direccion" => [
                    "departamento" => $dte->company->departamento ?? "02",
                    "municipio" => $dte->company->municipio ?? "15",
                    "distrito" => $dte->company->distrito ?? "10",
                    "complemento" => substr($dte->company->direccion_complemento ?? "Dirección del emisor", 0, 200),
                ],
                "telefono" => $dte->company->telefono,
                "correo" => $dte->company->email,
                "codEstable" => $dte->company->cod_estable ?? "0001",
                "codPuntoVenta" => $dte->company->cod_punto_venta ?? "0001",
            ],
            "sujetoExcluido" => [
                "tipoDocumento" => $tipoDocHacienda,
                "numDocumento" => $documentoExcluido,
                "nombre" => $dte->customer->nombre,
                "codActividad" => $dte->customer->cod_actividad ?? "41001",
                "descActividad" => $dte->customer->desc_actividad ?? "Varios",
                "direccion" => [
                    "departamento" => $dte->customer->departamento ?? "02",
                    "municipio" => $dte->customer->municipio ?? "15",
                    "distrito" => $dte->customer->distrito ?? "10",
                    "complemento" => substr($dte->customer->direccion_complemento ?? "Dirección conocida", 0, 200),
                ],
                "telefono" => $dte->customer->telefono ?? "22222222",
                "correo" => $dte->customer->email,
            ],
            "cuerpoDocumento" => $cuerpoDocumento,
            "resumen" => [
                "totalCompra" => round($totalCompra, 2),
                "descu" => 0.0,
                "totalDescu" => 0.0,
                "subTotal" => round($totalCompra, 2),
                "ivaRete" => 0.0,
                "reteRenta" => $rentaRetenida,
                "totalPagar" => $totalPagar,
                "totalLetras" => $this->numeroALetras($totalPagar),
                "condicionOperacion" => 1,
                "pagos" => [
                    [
                        "codigo" => "01",
                        "montoPago" => $totalPagar,
                        "referencia" => null,
                        "periodo" => null,
                        "plazo" => null,
                    ],
                ],
                "observaciones" => null,
            ],
            "apendice" => null,
        ];
    }

    /**
     * Evento de Invalidación - Versión 3 (invalidacion-schema-v3.json)
     */
    public function generarEstructuraInvalidacion(
        Dte $dte,
        string $motivo,
        ?string $nombreResponsable = null,
        ?string $documentoResponsable = null,
        int $tipoAnulacion = 2,
        ?string $codigoGeneracionR = null
    ): array {
        $dte->load(['company', 'customer']);

        $nombreResp = $nombreResponsable ?? $dte->company->nombre;
        $docRespClean = preg_replace('/[^0-9]/', '', $documentoResponsable ?? $dte->company->nit);
        $docReceptorClean = preg_replace('/[^0-9A-Za-z]/', '', $dte->customer->num_documento ?? '');

        return [
            "identificacion" => [
                "version" => 3,
                "ambiente" => $dte->company->ambiente,
                "codigoGeneracion" => strtoupper(Str::uuid()->toString()),
                "fecAnula" => now()->format('Y-m-d'),
                "horAnula" => now()->format('H:i:s'),
                "fusion" => null,
            ],
            "emisor" => [
                "nit" => preg_replace('/[^0-9]/', '', $dte->company->nit),
                "nombre" => $dte->company->nombre,
                "nomEstablecimiento" => $dte->company->nombre_comercial ?? "Casa Matriz",
                "codEstableMH" => $dte->company->cod_estable_mh ?? null,
                "codEstable" => $dte->company->cod_estable ?? "0001",
                "codPuntoVentaMH" => $dte->company->cod_punto_venta_mh ?? null,
                "codPuntoVenta" => $dte->company->cod_punto_venta ?? "0001",
                "telefono" => $dte->company->telefono,
                "correo" => $dte->company->email,
            ],
            "documento" => [
                "tipoDte" => $dte->tipo_dte,
                "codigoGeneracion" => $dte->codigo_generacion,
                "selloRecibido" => $dte->sello_recepcion,
                "numeroControl" => $dte->numero_control,
                "fecEmi" => $dte->fecha_emision->format('Y-m-d'),
                "montoIva" => round((float) ($dte->iva ?? 0), 2),
                "codigoGeneracionR" => $tipoAnulacion === 2 ? null : $codigoGeneracionR,
                "tipoDocumento" => $dte->customer->tipo_documento ?? "36",
                "numDocumento" => $docReceptorClean ?: null,
                "nombre" => $dte->customer->nombre ?? null,
                "telefono" => $dte->customer->telefono ?? null,
                "correo" => $dte->customer->email ?? null,
            ],
            "motivo" => [
                "tipoAnulacion" => $tipoAnulacion,
                "motivoAnulacion" => $motivo,
                "nombreResponsable" => $nombreResp,
                "tipDocResponsable" => "36",
                "numDocResponsable" => $docRespClean,
                "nombreSolicita" => $dte->customer->nombre ?? $nombreResp,
                "tipDocSolicita" => $dte->customer->tipo_documento ?? "36",
                "numDocSolicita" => $docReceptorClean ?: $docRespClean,
            ],
        ];
    }

    /**
     * Evento de Contingencia - Versión 4 (contingencia-schema-v4.json)
     */
    public function generarEstructuraContingenciaIndividual(Dte $dte): array
    {
        $company = $dte->company;

        return [
            "identificacion" => [
                "version" => 4,
                "ambiente" => $company->ambiente,
                "codigoGeneracion" => strtoupper((string) Str::uuid()),
                "fTransmision" => now()->format('Y-m-d'),
                "hTransmision" => now()->format('H:i:s'),
            ],
            "emisor" => [
                "nit" => preg_replace('/[^0-9]/', '', $company->nit),
                "nombre" => $company->nombre,
                "nombreResponsable" => $company->nombre_responsable ?? $company->nombre,
                "tipoDocResponsable" => "36",
                "numeroDocResponsable" => preg_replace('/[^0-9]/', '', $company->nit),
                "codEstableMH" => $company->cod_estable_mh ?? null,
                "codPuntoVenta" => $company->cod_punto_venta ?? null,
                "codPuntoVentaMH" => $company->cod_punto_venta_mh ?? null,
                "telefono" => $company->telefono,
                "correo" => $company->email,
            ],
            "detalleDTE" => [
                [
                    "noItem" => 1,
                    "codigoGeneracion" => (string) $dte->codigo_generacion,
                    "tipoDoc" => (string) $dte->tipo_dte,
                ],
            ],
            "motivo" => [
                "fInicio" => $dte->fecha_emision->format('Y-m-d'),
                "fFin" => $dte->fecha_emision->format('Y-m-d'),
                "hInicio" => $dte->fecha_emision->copy()->subMinutes(5)->format('H:i:s'),
                "hFin" => $dte->fecha_emision->format('H:i:s'),
                "tipoContingencia" => 1,
                "motivoContingencia" => "Falla de conexión a internet en el establecimiento",
            ],
        ];
    }

    public function generarNumeroControl(string $tipoDte): string
    {
        $establecimiento = "M001";
        $puntoVenta = "P001";

        $ultimoDte = Dte::where('tipo_dte', $tipoDte)
            ->where('company_id', auth()->user()->company_id)
            ->latest()
            ->first();

        $correlativoNumero = $ultimoDte ? (int) substr($ultimoDte->numero_control, -15) + 1 : 1;

        return "DTE-" .
            $tipoDte . "-" .
            $establecimiento . $puntoVenta . "-" .
            str_pad($correlativoNumero, 15, '0', STR_PAD_LEFT);
    }

    private function numeroALetras($numero): string
    {
        if ($numero == 0) {
            return 'CERO DOLARES CON 00/100';
        }

        $entero = floor($numero);
        $centavos = round(($numero - $entero) * 100);

        $fmt = new \NumberFormatter('es', \NumberFormatter::SPELLOUT);
        $letras = strtoupper($fmt->format($entero));
        $letras = str_replace('UNO', 'UN', $letras);

        return $letras . ' DOLARES CON ' . str_pad($centavos, 2, '0', STR_PAD_LEFT) . '/100';
    }
}