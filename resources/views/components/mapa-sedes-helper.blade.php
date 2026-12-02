<script>
window.CaliGIS = window.CaliGIS || {
    CALI_CENTER: [3.4516, -76.5320],

    getBoundsCali: function () {
        if (typeof L === 'undefined') return null;
        return L.latLngBounds([3.2950, -76.6600], [3.5350, -76.4550]);
    },

    esCoordenadaEnCali: function (lat, lng) {
        if (!lat || !lng) return false;
        if (lat < 3.30000000 || lat > 3.53000000 || lng < -76.65000000 || lng > -76.46500000) {
            return false;
        }
        if (lat < 3.31200000 && lng > -76.54000000) {
            return false;
        }
        if (lat > 3.50000000 && lng > -76.53500000) {
            return false;
        }
        if (lng > -76.46800000 && lat < 3.48000000) {
            return false;
        }
        return true;
    },

    redimensionar: function (map, delayMs) {
        const delay = typeof delayMs === 'number' ? delayMs : 250;
        setTimeout(() => {
            if (map && typeof map.invalidateSize === 'function') {
                map.invalidateSize();
            }
        }, delay);
    },

    escaparHtml: function (valor) {
        if (valor === null || valor === undefined) return '';
        return String(valor)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    },

    dibujarSedesEstaticas: function (map, puntosAtencion, options) {
        if (!map || typeof L === 'undefined') return null;

        const opts = options || {};
        if (opts.replace !== false && map._caliSedesLayer) {
            map.removeLayer(map._caliSedesLayer);
        }

        const layerGroup = L.layerGroup().addTo(map);
        map._caliSedesLayer = layerGroup;

        const sedePrincipalIcon = L.divIcon({
            className: 'custom-pin-principal',
            html: '<div style="background-color: #D4AF37; width: 46px; height: 46px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid #ffffff; box-shadow: 0 4px 10px rgba(0,0,0,0.35); color: #002244; font-size: 20px;"><i class="fa-solid fa-landmark"></i></div>',
            iconSize: [46, 46],
            iconAnchor: [23, 23]
        });

        const sedeComunaIcon = L.divIcon({
            className: 'custom-pin-sede',
            html: '<div style="background-color: #003366; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid #ffffff; box-shadow: 0 3px 8px rgba(0,0,0,0.3); color: #ffffff; font-size: 17px;"><i class="fa-solid fa-building"></i></div>',
            iconSize: [40, 40],
            iconAnchor: [20, 20]
        });

        const renderizarPuntos = (lista) => {
            if (!Array.isArray(lista)) return;
            lista.forEach((pto) => {
                const lat = parseFloat(pto.latitud);
                const lng = parseFloat(pto.longitud);
                if (Number.isNaN(lat) || Number.isNaN(lng)) return;

                const esPrincipal = Boolean(pto.es_principal);
                const icon = esPrincipal ? sedePrincipalIcon : sedeComunaIcon;
                const marker = L.marker([lat, lng], {
                    icon: icon,
                    zIndexOffset: esPrincipal ? 450 : 350
                }).addTo(layerGroup);

                const nombre = window.CaliGIS.escaparHtml(pto.nombre || 'Punto de Atención');
                const direccion = window.CaliGIS.escaparHtml(pto.direccion || 'Santiago de Cali');
                const telefono = window.CaliGIS.escaparHtml(pto.telefono || 'Sin teléfono');
                const comunaTxt = pto.comuna_numero ? ('Comuna ' + window.CaliGIS.escaparHtml(pto.comuna_numero)) : 'Cali';
                const tipoTxt = esPrincipal
                    ? 'Sede Principal (' + comunaTxt + ')'
                    : 'CALI Zonal (' + comunaTxt + ')';
                const badgeClass = esPrincipal
                    ? 'bg-amber-100 text-amber-900 border border-amber-300'
                    : 'bg-blue-100 text-blue-900 border border-blue-300';

                marker.bindPopup(
                    '<div class="text-xs p-1 min-w-[200px]">' +
                        '<strong class="text-cali-blue block font-bold text-sm">' + nombre + '</strong>' +
                        '<div class="text-slate-700 mt-1"><i class="fa-solid fa-map-pin mr-1 text-slate-600"></i>' + comunaTxt + '</div>' +
                        '<div class="text-slate-700 mt-0.5"><i class="fa-solid fa-location-dot mr-1 text-slate-600"></i>' + direccion + '</div>' +
                        '<div class="text-slate-700 mt-0.5"><i class="fa-solid fa-phone mr-1 text-slate-600"></i>' + telefono + '</div>' +
                        '<span class="inline-block mt-2 px-2 py-0.5 rounded text-[11px] font-bold ' + badgeClass + '">' + tipoTxt + '</span>' +
                    '</div>'
                );

                if (typeof opts.onSedeClick === 'function') {
                    marker.on('click', () => opts.onSedeClick(pto, marker));
                }
            });
        };

        if (Array.isArray(puntosAtencion) && puntosAtencion.length > 0) {
            renderizarPuntos(puntosAtencion);
        } else {
            fetch('/api/puntos-atencion', { headers: { 'Accept': 'application/json' } })
                .then((res) => res.ok ? res.json() : null)
                .then((payload) => {
                    if (payload && payload.success && Array.isArray(payload.data)) {
                        renderizarPuntos(payload.data);
                    }
                })
                .catch((err) => {
                    console.error('Error al cargar puntos de atención:', err);
                });
        }

        return layerGroup;
    }
};
</script>
