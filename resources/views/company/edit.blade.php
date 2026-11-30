<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Configuración de Emisor (DTE)') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

        @if ($errors->any())
                    <div class="mt-6 p-4 text-sm text-red-700 bg-red-100 rounded-lg">
                        <ul class="list-disc ms-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

            
            <form method="post" action="{{ route('company.update') }}" class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                @csrf
                @method('patch')

                <header>
                    @if (session('status') === 'company-updated')
                        <p class="text-sm font-bold text-green-600 mb-4">{{ __('Datos guardados correctamente.') }}</p>
                    @endif
                    <h2 class="text-lg font-medium text-gray-900">Datos Fiscales</h2>
                    <p class="mt-1 text-sm text-gray-600">Actualiza la información legal de tu negocio para la firma de DTE.</p>
                </header>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="nombre" value="Razón Social / Nombre" />
                        <x-text-input id="nombre" name="nombre" type="text" class="mt-1 block w-full" :value="old('nombre', $company->nombre)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('nombre')" />
                    </div>

                    <div>
                        <x-input-label for="nombre_comercial" value="Nombre Comercial" />
                        <x-text-input id="nombre_comercial" name="nombre_comercial" type="text" class="mt-1 block w-full" :value="old('nombre_comercial', $company->nombre_comercial)" required />
                    </div>

                    <div>
                        <x-input-label for="nit" value="NIT (Sin guiones)" />
                        <x-text-input id="nit" name="nit" type="text" class="mt-1 block w-full" :value="old('nit', $company->nit)" required maxlength="14" />
                    </div>

                    <div>
                        <x-input-label for="nrc" value="NRC" />
                        <x-text-input id="nrc" name="nrc" type="text" class="mt-1 block w-full" :value="old('nrc', $company->nrc)" required />
                    </div>
                </div>

                <hr class="my-8">

                <header>
                    <h2 class="text-lg font-medium text-gray-900">Actividad y Ubicación</h2>
                </header>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <x-input-label for="select_actividad" value="Actividad Económica" />
                        <select id="select-actividad" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm select2">
    <option value="">-- Seleccione una actividad --</option>
    @foreach($actividades as $actividad)
        <option value="{{ $actividad->codigo }}" {{ $company->cod_actividad == $actividad->codigo ? 'selected' : '' }}>
            {{ $actividad->codigo }} | {{ $actividad->descripcion }}
        </option>
    @endforeach
</select>
                    </div>

            <input type="hidden" id="actividadd" name="desc_actividad" value="{{ old('desc_actividad', $company->desc_actividad) }}">

                    <div>
                        <x-input-label for="cod_actividad" value="Código de Actividad (MH)" />
                        <x-text-input id="cod_actividad" name="cod_actividad" type="text" class="mt-1 block w-full bg-gray-100" :value="old('cod_actividad', $company->cod_actividad)" readonly required />
                    </div>

                    <div>
                        <x-input-label for="departamento" value="Departamento" />
                        <select name="departamento" id="departamento" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">-- Seleccione --</option>
                            @foreach($departamentos as $depto)
                                <option value="{{ $depto->codigo }}" {{ old('departamento', $company->departamento) == $depto->codigo ? 'selected' : '' }}>
                                    {{ $depto->codigo }} - {{ $depto->valor }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="municipio" value="Municipio" />
                        <select name="municipio" id="municipio"
                                data-selected="{{ old('municipio', $company->municipio) }}"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">-- Seleccione Municipio --</option>
                            @foreach($municipios as $muni)
                                <option value="{{ $muni->codigo }}" {{ old('municipio', $company->municipio) == $muni->codigo ? 'selected' : '' }}>
                                    {{ $muni->codigo }} - {{ $muni->valor }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="distrito" value="Distrito (CAT-008)" />
                        <select name="distrito" id="distrito"
                                data-selected="{{ old('distrito', $company->distrito) }}"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">-- Seleccione Distrito --</option>
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('distrito')" />
                    </div>

                    <div>
                        <x-input-label for="tipo_regimen" value="Tipo de Régimen (Solo Exportación)" />
                        <select name="tipo_regimen" id="tipo_regimen" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">No aplica</option>
                            <option value="EX-1" {{ old('tipo_regimen', $company->tipo_regimen) == 'EX-1' ? 'selected' : '' }}>EX-1 | Exportación Definitiva</option>
                            <option value="EX-2" {{ old('tipo_regimen', $company->tipo_regimen) == 'EX-2' ? 'selected' : '' }}>EX-2 | Exportación Temporal</option>
                            <option value="EX-3" {{ old('tipo_regimen', $company->tipo_regimen) == 'EX-3' ? 'selected' : '' }}>EX-3 | Re-Exportación</option>
                            <option value="TA-1" {{ old('tipo_regimen', $company->tipo_regimen) == 'TA-1' ? 'selected' : '' }}>TA-1 | Tránsito Aduanero</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <x-input-label for="direccion_complemento" value="Dirección Completa" />
                        <x-text-input id="direccion_complemento" name="direccion_complemento" type="text" class="mt-1 block w-full" :value="old('direccion_complemento', $company->direccion_complemento)" required />
                    </div>
</div>
                <hr class="my-8">

                <header>
                    <h2 class="text-lg font-medium text-gray-900">Credenciales de API</h2>
                </header>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="api_usuario" value="Usuario API" />
                        <x-text-input id="api_usuario" name="api_usuario" type="text" class="mt-1 block w-full" :value="old('api_usuario', $company->api_usuario)" />
                    </div>

                    <div>
                        <x-input-label for="api_password" value="Password API" />
                        <x-text-input id="api_password" name="api_password" type="text" class="mt-1 block w-full" :value="old('api_password', $company->api_password)" />
                    </div>

                    <div>
                        <x-input-label for="password_privado" value="Password Privado MH" />
                        <x-text-input id="password_privado" name="password_privado" type="text" class="mt-1 block w-full" :value="old('password_privado', $company->password_privado)" />
                    </div>

                    <div>
                        <x-input-label for="ambiente" value="Ambiente" />
                        <select name="ambiente" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="00" {{ $company->ambiente == '00' ? 'selected' : '' }}>Pruebas</option>
                            <option value="01" {{ $company->ambiente == '01' ? 'selected' : '' }}>Producción</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="telefono" value="Teléfono" />
                        <x-text-input id="telefono" name="telefono" type="text" class="mt-1 block w-full" :value="old('telefono', $company->telefono)" required />
                    </div>

                    <div>
                        <x-input-label for="email" value="Email de la Empresa" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $company->email)" required />
                    </div>
                </div>

                
                <div class="flex items-center gap-4 mt-8">
                    <x-primary-button>{{ __('Guardar Cambios') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            const selectActividad = $('#select-actividad').select2({
                placeholder: "Busca por nombre o código...",
                allowClear: true,
                width: '100%'
            });

            selectActividad.on('select2:select', function (e) {
    var codigo = e.params.data.id; // El 'value' del option (ej: 96092)
    var textoCompleto = e.params.data.text; // El texto (ej: 96092 | Servicios n.c.p.)
    
    // Limpiamos la descripción: tomamos solo lo que está después del pipe |
    var descripcion = textoCompleto.includes('|') 
                      ? textoCompleto.split('|')[1].trim() 
                      : textoCompleto;

    // Llenamos los inputs que SI se van al controlador
    $('#cod_actividad').val(codigo);
    $('#actividadd').val(descripcion); 

    
});

            selectActividad.on('select2:unselect', function (e) {
                $('#cod_actividad').val('');
            });

const $depto = $('#departamento');
            const $muni = $('#municipio');
            const $dist = $('#distrito');

            function cargarMunicipios(deptoCod, muniPre = '', distPre = '') {
                $muni.html('<option value="">Cargando...</option>');
                $dist.html('<option value="">-- Seleccione Distrito --</option>');

                if (!deptoCod) {
                    $muni.html('<option value="">-- Seleccione Municipio --</option>');
                    return;
                }

                $.get(`/catalogos/municipios/${deptoCod}`, function (data) {
                    let options = '<option value="">-- Seleccione Municipio --</option>';
                    data.forEach(function (m) {
                        const sel = String(m.codigo) === String(muniPre) ? 'selected' : '';
                        options += `<option value="${m.codigo}" ${sel}>${m.codigo} - ${m.valor}</option>`;
                    });
                    $muni.html(options);

                    if (muniPre) {
                        cargarDistritos(deptoCod, muniPre, distPre);
                    }
                });
            }

            function cargarDistritos(deptoCod, muniCod, distPre = '') {
                $dist.html('<option value="">Cargando...</option>');

                if (!deptoCod || !muniCod) {
                    $dist.html('<option value="">-- Seleccione Distrito --</option>');
                    return;
                }

                $.get(`/catalogos/distritos/${deptoCod}/${muniCod}`, function (data) {
                    let options = '<option value="">-- Seleccione Distrito --</option>';
                    data.forEach(function (d) {
                        const sel = String(d.codigo) === String(distPre) ? 'selected' : '';
                        options += `<option value="${d.codigo}" ${sel}>${d.codigo} - ${d.valor}</option>`;
                    });
                    $dist.html(options);

                    if (!distPre && data.length === 1) {
                        $dist.val(data[0].codigo);
                    }
                });
            }

            $depto.on('change', function () {
                cargarMunicipios($(this).val());
            });

            $muni.on('change', function () {
                cargarDistritos($depto.val(), $(this).val());
            });

            // Precarga automática al abrir Edit
            const initDepto = $depto.val();
            const initMuni = $muni.data('selected') || $muni.val();
            const initDist = $dist.data('selected') || $dist.val();

            if (initDepto) {
                cargarMunicipios(initDepto, initMuni, initDist);
            }

        });
    </script>
</x-app-layout>