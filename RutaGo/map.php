<?php
$pageTitle = 'Mapa RutaGo';
require 'includes/header.php';

$advertencias = $conn->query("
    SELECT a.*, CONCAT(u.primerNombre, ' ', u.primerApellido) AS conductor
    FROM advertencia a
    JOIN usuario u ON a.usuario_id = u.idUsuario
    WHERE a.latitud IS NOT NULL AND a.longitud IS NOT NULL
    ORDER BY a.fecha DESC, a.hora DESC
");

$advertenciasArray = [];
while ($row = $advertencias->fetch_assoc()) {
    $advertenciasArray[] = $row;
}

$totalTrafico = 0;
$totalAccidente = 0;
$totalControl = 0;
foreach ($advertenciasArray as $a) {
    if ($a['tipoAdvertencia'] === 'Tráfico') $totalTrafico++;
    elseif ($a['tipoAdvertencia'] === 'Accidente') $totalAccidente++;
    elseif ($a['tipoAdvertencia'] === 'Control policial') $totalControl++;
}
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css">
<script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>

<style>
.main-content { padding-bottom: 0 !important; overflow: hidden; }

.map-page {
    display: flex;
    gap: 1rem;
    height: calc(100vh - 120px);
    min-height: 500px;
    overflow: hidden;
}

.map-sidebar {
    width: 300px;
    min-width: 300px;
    display: flex;
    flex-direction: column;
    gap: 0.7rem;
    overflow-y: auto;
    padding-right: 0.3rem;
    padding-bottom: 1rem;
}

.map-sidebar::-webkit-scrollbar { width: 4px; }
.map-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 999px; }

.map-container {
    flex: 1;
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.08);
    min-height: 500px;
}

#main-map { width: 100%; height: 100%; background: #1a2035; }
.leaflet-container { width: 100% !important; height: 100% !important; background: #1a2035; }

.map-card {
    background: rgba(10,18,34,0.92);
    border: 1px solid rgba(255,255,255,0.07);
    border-radius: 14px;
    padding: 0.9rem;
    flex-shrink: 0;
}

.map-card h4 {
    margin: 0 0 0.6rem;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.06em;
}

.search-input-map {
    width: 100%;
    padding: 0.6rem 0.9rem;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.1);
    background: rgba(255,255,255,0.05);
    color: var(--text);
    font-size: 0.88rem;
    outline: none;
    transition: border 0.2s;
    box-sizing: border-box;
}

.search-input-map:focus { border-color: var(--accent); }

.search-suggestions {
    list-style: none;
    margin: 0.3rem 0 0;
    padding: 0;
    background: rgba(10,18,34,0.98);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px;
    max-height: 160px;
    overflow-y: auto;
    display: none;
    z-index: 9999;
    position: relative;
}

.search-suggestions li {
    padding: 0.5rem 0.9rem;
    cursor: pointer;
    font-size: 0.82rem;
    color: #f0f0f0;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    transition: background 0.15s;
    line-height: 1.4;
}

.search-suggestions li:hover { background: rgba(96,165,250,0.15); }
.search-suggestions li:last-child { border-bottom: none; }

.route-btn {
    width: 100%;
    padding: 0.6rem;
    border-radius: 10px;
    border: none;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    margin-top: 0.4rem;
}

.route-btn-primary { background: linear-gradient(135deg, #60a5fa, #2563eb); color: #fff; box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
.route-btn-primary:hover { opacity: 0.9; }
.route-btn-success { background: linear-gradient(135deg, #34d399, #059669); color: #fff; }
.route-btn-success:hover { opacity: 0.9; }
.route-btn-danger { background: rgba(251,113,133,0.1); color: var(--danger); border: 1px solid rgba(251,113,133,0.2); }
.route-btn-danger:hover { background: rgba(251,113,133,0.2); }
.route-btn-warning { background: rgba(251,191,36,0.1); color: #fbbf24; border: 1px solid rgba(251,191,36,0.2); }
.route-btn-warning:hover { background: rgba(251,191,36,0.2); }

.filter-pills { display: flex; flex-wrap: wrap; gap: 0.35rem; }

.filter-pill {
    padding: 0.28rem 0.75rem;
    border-radius: 999px;
    border: 1px solid rgba(255,255,255,0.1);
    background: rgba(255,255,255,0.05);
    color: var(--text-muted);
    font-size: 0.76rem;
    cursor: pointer;
    transition: all 0.2s;
    font-weight: 500;
}

.filter-pill:hover { background: rgba(255,255,255,0.1); color: #fff; }
.filter-pill.active { background: rgba(96,165,250,0.15); color: var(--accent); border-color: rgba(96,165,250,0.3); }
.filter-pill.trafico.active { background: rgba(251,191,36,0.15); color: #fbbf24; border-color: rgba(251,191,36,0.3); }
.filter-pill.accidente.active { background: rgba(251,113,133,0.15); color: var(--danger); border-color: rgba(251,113,133,0.3); }
.filter-pill.control.active { background: rgba(52,211,153,0.15); color: var(--success); border-color: rgba(52,211,153,0.3); }

.stat-row { display: flex; justify-content: space-between; gap: 0.4rem; }

.stat-item {
    flex: 1;
    background: rgba(255,255,255,0.04);
    border-radius: 8px;
    padding: 0.5rem 0.3rem;
    text-align: center;
    border: 1px solid rgba(255,255,255,0.05);
}

.stat-item .num { font-size: 1.2rem; font-weight: 700; color: #f0f0f0; line-height: 1; }
.stat-item .lbl { font-size: 0.65rem; color: var(--text-muted); margin-top: 2px; }

.warning-list { display: flex; flex-direction: column; gap: 0.4rem; max-height: 180px; overflow-y: auto; }
.warning-list::-webkit-scrollbar { width: 3px; }
.warning-list::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 999px; }

.warning-item {
    padding: 0.55rem 0.7rem;
    border-radius: 10px;
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.06);
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    gap: 0.5rem;
    align-items: flex-start;
}

.warning-item:hover { background: rgba(96,165,250,0.08); border-color: rgba(96,165,250,0.2); transform: translateX(2px); }
.warning-item-icon { font-size: 1rem; flex-shrink: 0; margin-top: 1px; }
.warning-item-info { flex: 1; overflow: hidden; }
.warning-item-tipo { font-size: 0.78rem; font-weight: 600; color: #f0f0f0; }
.warning-item-dir { font-size: 0.73rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.warning-item-fecha { font-size: 0.68rem; color: #475569; margin-top: 1px; }

.route-info {
    background: rgba(10,18,34,0.95);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 10px;
    padding: 0.5rem;
    display: none;
    margin-top: 0.4rem;
    max-height: 200px;
    overflow-y: auto;
}

.nav-status {
    background: rgba(52,211,153,0.1);
    border: 1px solid rgba(52,211,153,0.25);
    border-radius: 8px;
    padding: 0.6rem;
    font-size: 0.82rem;
    color: var(--success);
    display: none;
    margin-top: 0.4rem;
    text-align: center;
}

.my-location-btn {
    position: absolute;
    bottom: 120px;
    right: 10px;
    z-index: 999;
    background: rgba(10,18,34,0.95);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px;
    padding: 0.55rem 0.65rem;
    cursor: pointer;
    font-size: 1.1rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    transition: all 0.2s;
}

.my-location-btn:hover { background: rgba(96,165,250,0.2); }

.report-btn {
    position: absolute;
    bottom: 60px;
    right: 10px;
    z-index: 999;
    background: rgba(251,191,36,0.15);
    border: 1px solid rgba(251,191,36,0.3);
    border-radius: 10px;
    padding: 0.55rem 0.65rem;
    cursor: pointer;
    font-size: 1.1rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    transition: all 0.2s;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
}

.report-btn:hover { background: rgba(251,191,36,0.25); }

.route-option {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.5rem 0.7rem;
    border-radius: 8px;
    margin-bottom: 0.4rem;
    cursor: pointer;
    transition: all 0.2s;
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.08);
}

.route-option:hover { background: rgba(96,165,250,0.1); border-color: rgba(96,165,250,0.25); }
.route-option.selected { background: rgba(96,165,250,0.15); border-color: rgba(96,165,250,0.4); }
.route-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
.route-option-info { flex: 1; }
.route-option-label { font-size: 0.82rem; font-weight: 600; color: #f0f0f0; }
.route-option-detail { font-size: 0.74rem; color: var(--text-muted); }
.route-active-badge { font-size: 0.7rem; font-weight: 700; color: var(--accent); }

.leaflet-popup-content-wrapper {
    background: rgba(10,18,34,0.97) !important;
    border: 1px solid rgba(255,255,255,0.1) !important;
    border-radius: 14px !important;
    color: #f0f0f0 !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.4) !important;
}

.leaflet-popup-tip { background: rgba(10,18,34,0.97) !important; }
.leaflet-popup-content { color: #f0f0f0 !important; margin: 12px !important; }
.popup-title { font-weight: 700; font-size: 0.95rem; margin-bottom: 4px; }
.popup-conductor { font-size: 0.82rem; color: #94a3b8; margin-bottom: 6px; }
.popup-desc { font-size: 0.85rem; margin-bottom: 6px; line-height: 1.5; }
.popup-meta { font-size: 0.78rem; color: #64748b; }
.leaflet-routing-container { display: none !important; }
</style>

<div class="map-page">
    <div class="map-sidebar">

        <div class="map-card">
            <h4>🧭 Navegación</h4>
            <div style="position:relative;">
                <input type="text" id="dest-search" class="search-input-map" placeholder="¿A dónde vas?">
                <ul class="search-suggestions" id="dest-suggestions"></ul>
            </div>
            <div style="position:relative;margin-top:0.5rem;">
                <input type="text" id="origin-search" class="search-input-map" placeholder="Origen (opcional)">
                <ul class="search-suggestions" id="origin-suggestions"></ul>
            </div>
            <button class="route-btn route-btn-primary" onclick="calcularRuta()">🗺️ Calcular ruta</button>
            <button class="route-btn route-btn-success" onclick="iniciarNavegacion()" id="start-nav-btn" style="display:none;">▶️ Iniciar navegación</button>
            <button class="route-btn route-btn-warning" onclick="finalizarNavegacion()" id="stop-nav-btn" style="display:none;">⏹️ Finalizar navegación</button>
            <button class="route-btn route-btn-danger" onclick="limpiarRuta()" id="clear-route-btn" style="display:none;">✕ Limpiar ruta</button>
            <div class="route-info" id="route-info"></div>
            <div class="nav-status" id="nav-status">Navegación activa — siguiendo tu ubicación</div>
        </div>

        <div class="map-card">
            <h4>📊 Advertencias en mapa</h4>
            <div class="stat-row">
                <div class="stat-item">
                    <div class="num"><?php echo count($advertenciasArray); ?></div>
                    <div class="lbl">Total</div>
                </div>
                <div class="stat-item">
                    <div class="num" style="color:#fbbf24;"><?php echo $totalTrafico; ?></div>
                    <div class="lbl">Tráfico</div>
                </div>
                <div class="stat-item">
                    <div class="num" style="color:var(--danger);"><?php echo $totalAccidente; ?></div>
                    <div class="lbl">Accidentes</div>
                </div>
                <div class="stat-item">
                    <div class="num" style="color:var(--success);"><?php echo $totalControl; ?></div>
                    <div class="lbl">Controles</div>
                </div>
            </div>
        </div>

        <div class="map-card">
            <h4>🎯 Filtrar</h4>
            <div class="filter-pills">
                <button class="filter-pill active" onclick="filterMap('todos', this)">Todos</button>
                <button class="filter-pill trafico" onclick="filterMap('Tráfico', this)">🚗 Tráfico</button>
                <button class="filter-pill accidente" onclick="filterMap('Accidente', this)">🚨 Accidente</button>
                <button class="filter-pill control" onclick="filterMap('Control policial', this)">👮 Control</button>
            </div>
        </div>

        <div class="map-card">
            <h4>🕐 Búsquedas recientes</h4>
            <div class="warning-list" id="recent-searches">
                <p style="color:var(--text-muted);font-size:0.78rem;text-align:center;padding:0.5rem 0;">Cargando...</p>
            </div>
        </div>

        <div class="map-card" style="flex:1;min-height:0;">
            <h4>⚠️ Incidentes</h4>
            <div class="warning-list">
                <?php if (count($advertenciasArray) === 0): ?>
                    <p style="color:var(--text-muted);font-size:0.82rem;text-align:center;padding:0.8rem 0;">
                        No hay advertencias con ubicación.<br>
                        <a href="warnings.php" style="color:var(--accent);">Reportar una</a>
                    </p>
                <?php endif; ?>
                <?php foreach ($advertenciasArray as $a): ?>
                    <?php
                        $icon = '⚠️';
                        if ($a['tipoAdvertencia'] === 'Tráfico') $icon = '🚗';
                        elseif ($a['tipoAdvertencia'] === 'Accidente') $icon = '🚨';
                        elseif ($a['tipoAdvertencia'] === 'Control policial') $icon = '👮';
                    ?>
                    <div class="warning-item" onclick="irAAdvertencia(<?php echo $a['latitud']; ?>, <?php echo $a['longitud']; ?>)">
                        <span class="warning-item-icon"><?php echo $icon; ?></span>
                        <div class="warning-item-info">
                            <div class="warning-item-tipo"><?php echo sanitize($a['tipoAdvertencia']); ?></div>
                            <div class="warning-item-dir"><?php echo sanitize($a['direccion']); ?></div>
                            <div class="warning-item-fecha"><?php echo $a['fecha'] . ' ' . substr($a['hora'], 0, 5); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>

    <div class="map-container">
        <div id="main-map"></div>
        <button class="my-location-btn" onclick="irAMiUbicacion()" title="Mi ubicación">📍</button>
        <a href="warnings.php" class="report-btn" title="Reportar advertencia">⚠️</a>
    </div>
</div>

<script>
const advertencias = <?php echo json_encode($advertenciasArray); ?>;

window.addEventListener('load', function() {
    const map = L.map('main-map', { zoomControl: true }).setView([4.5339, -75.6811], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    let myLocationMarker = null;
    let myLocationCircle = null;
    let routingControl = null;
    let originCoords = null;
    let destCoords = null;
    let navInterval = null;
    let selectedRouteIndex = 0;
    let allRoutes = [];

    const routeColors = ['#60a5fa', '#34d399', '#fbbf24'];
    const routeLabels = ['Ruta principal', 'Alternativa 1', 'Alternativa 2'];

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            actualizarMiUbicacion(pos.coords.latitude, pos.coords.longitude);
            map.setView([pos.coords.latitude, pos.coords.longitude], 14);
        }, () => {});
    }

    function actualizarMiUbicacion(lat, lng) {
        if (myLocationMarker) map.removeLayer(myLocationMarker);
        if (myLocationCircle) map.removeLayer(myLocationCircle);
        myLocationCircle = L.circle([lat, lng], {
            radius: 80, color: '#60a5fa', fillColor: '#60a5fa', fillOpacity: 0.15, weight: 1
        }).addTo(map);
        myLocationMarker = L.marker([lat, lng], {
            icon: L.divIcon({
                className: '',
                html: `<div style="width:18px;height:18px;border-radius:50%;background:#60a5fa;border:3px solid #fff;box-shadow:0 0 0 4px rgba(96,165,250,0.3);"></div>`,
                iconSize: [18, 18], iconAnchor: [9, 9]
            })
        }).addTo(map).bindPopup('📍 Tu ubicación actual');
        originCoords = [lat, lng];
    }

    function getIcon(tipo) {
        const colors = { 'Tráfico': '#fbbf24', 'Accidente': '#fb7185', 'Control policial': '#34d399' };
        const emojis = { 'Tráfico': '🚗', 'Accidente': '🚨', 'Control policial': '👮' };
        const color = colors[tipo] || '#60a5fa';
        const emoji = emojis[tipo] || '⚠️';
        return L.divIcon({
            className: '',
            html: `<div style="width:36px;height:36px;border-radius:50% 50% 50% 0;background:${color};border:2px solid rgba(255,255,255,0.8);display:flex;align-items:center;justify-content:center;font-size:14px;box-shadow:0 4px 12px rgba(0,0,0,0.4);transform:rotate(-45deg);"><span style="transform:rotate(45deg)">${emoji}</span></div>`,
            iconSize: [36, 36], iconAnchor: [18, 36], popupAnchor: [0, -36]
        });
    }

    let markers = [];
    advertencias.forEach(a => {
        if (!a.latitud || !a.longitud) return;
        const marker = L.marker([parseFloat(a.latitud), parseFloat(a.longitud)], { icon: getIcon(a.tipoAdvertencia) });
        marker.bindPopup(`
            <div class="popup-title">${a.tipoAdvertencia}</div>
            <div class="popup-conductor">👤 ${a.conductor}</div>
            <div class="popup-desc">${a.descripcion}</div>
            <div class="popup-meta">📍 ${a.direccion}<br>🕐 ${a.fecha} ${a.hora}</div>
        `);
        marker.tipo = a.tipoAdvertencia;
        marker.addTo(map);
        markers.push(marker);
    });

    window.filterMap = function(tipo, btn) {
        document.querySelectorAll('.filter-pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        markers.forEach(m => {
            if (tipo === 'todos' || m.tipo === tipo) m.addTo(map);
            else map.removeLayer(m);
        });
    };

    window.irAAdvertencia = function(lat, lng) {
        map.setView([parseFloat(lat), parseFloat(lng)], 17);
        markers.forEach(m => {
            const ll = m.getLatLng();
            if (Math.abs(ll.lat - lat) < 0.0001 && Math.abs(ll.lng - lng) < 0.0001) m.openPopup();
        });
    };

    window.irAMiUbicacion = function() {
        if (!navigator.geolocation) { alert('Tu navegador no soporta geolocalización.'); return; }
        navigator.geolocation.getCurrentPosition(pos => {
            actualizarMiUbicacion(pos.coords.latitude, pos.coords.longitude);
            map.setView([pos.coords.latitude, pos.coords.longitude], 16);
        }, () => alert('No se pudo obtener tu ubicación.'));
    };

    window.irABusqueda = function(lat, lng, nombre) {
        map.setView([parseFloat(lat), parseFloat(lng)], 16);
        destCoords = [parseFloat(lat), parseFloat(lng)];
        document.getElementById('dest-search').value = nombre;
    };

    function cargarBusquedasRecientes() {
        fetch('get_searches.php')
            .then(r => r.json())
            .then(data => {
                const container = document.getElementById('recent-searches');
                if (!container) return;
                if (data.length === 0) {
                    container.innerHTML = '<p style="color:var(--text-muted);font-size:0.78rem;text-align:center;padding:0.5rem 0;">No hay búsquedas recientes.</p>';
                    return;
                }
                let html = '';
                data.forEach(s => {
                    const nombre = s.lugar || s.textoBusqueda;
                    const tieneCoords = s.latitud && s.longitud;
                    const nombreSeguro = nombre.replace(/'/g, '').substring(0, 40);
                    html += `
                        <div class="warning-item" onclick="${tieneCoords ? `irABusqueda(${s.latitud},${s.longitud},'${nombreSeguro}')` : ''}" style="${!tieneCoords ? 'cursor:default;' : ''}">
                            <span class="warning-item-icon">🔍</span>
                            <div class="warning-item-info">
                                <div class="warning-item-tipo">${nombreSeguro}</div>
                                <div class="warning-item-fecha">${new Date(s.fecha).toLocaleDateString('es-CO')}</div>
                            </div>
                        </div>`;
                });
                container.innerHTML = html;
            }).catch(() => {
                const container = document.getElementById('recent-searches');
                if (container) container.innerHTML = '<p style="color:var(--text-muted);font-size:0.78rem;text-align:center;padding:0.5rem 0;">No hay búsquedas recientes.</p>';
            });
    }

    function setupSearch(inputId, suggestionsId, onSelect) {
        const input = document.getElementById(inputId);
        const suggestions = document.getElementById(suggestionsId);
        let timeout = null;

        input.addEventListener('input', function() {
            clearTimeout(timeout);
            const q = this.value.trim();
            if (q.length < 3) { suggestions.style.display = 'none'; return; }
            timeout = setTimeout(() => {
                fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&limit=5&countrycodes=co&accept-language=es`)
                    .then(r => r.json())
                    .then(data => {
                        suggestions.innerHTML = '';
                        if (data.length === 0) { suggestions.style.display = 'none'; return; }
                        data.forEach(item => {
                            const li = document.createElement('li');
                            li.textContent = item.display_name;
                            li.addEventListener('click', () => {
                                const coords = [parseFloat(item.lat), parseFloat(item.lon)];
                                input.value = item.display_name;
                                suggestions.style.display = 'none';
                                onSelect(coords);

                                if (inputId === 'dest-search') {
                                    fetch('save_search.php', {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({
                                            textoBusqueda: item.display_name,
                                            tipo: 'lugar',
                                            nombre: item.display_name.split(',')[0].trim(),
                                            direccion: item.display_name,
                                            latitud: coords[0],
                                            longitud: coords[1]
                                        })
                                    }).then(r => r.json()).then(data => {
                                        if (data.success) cargarBusquedasRecientes();
                                    }).catch(() => {});
                                }
                            });
                            suggestions.appendChild(li);
                        });
                        suggestions.style.display = 'block';
                    }).catch(() => suggestions.style.display = 'none');
            }, 400);
        });

        document.addEventListener('click', e => {
            if (!input.contains(e.target) && !suggestions.contains(e.target)) suggestions.style.display = 'none';
        });
    }

    setupSearch('dest-search', 'dest-suggestions', coords => {
        destCoords = coords;
        map.setView(coords, 15);
    });

    setupSearch('origin-search', 'origin-suggestions', coords => {
        originCoords = coords;
    });

    function renderRouteOptions() {
        const info = document.getElementById('route-info');
        if (allRoutes.length === 0) return;
        info.style.display = 'block';
        let html = '';
        allRoutes.forEach((route, idx) => {
            const km = (route.summary.totalDistance / 1000).toFixed(1);
            const min = Math.round(route.summary.totalTime / 60);
            const isSelected = idx === selectedRouteIndex;
            html += `
                <div class="route-option ${isSelected ? 'selected' : ''}" onclick="selectRoute(${idx})">
                    <div class="route-dot" style="background:${routeColors[idx]};"></div>
                    <div class="route-option-info">
                        <div class="route-option-label" style="color:${isSelected ? 'var(--accent)' : '#f0f0f0'};">${routeLabels[idx]}</div>
                        <div class="route-option-detail">🛣️ ${km} km &nbsp;·&nbsp; ⏱️ ${min} min</div>
                    </div>
                    ${isSelected ? '<span class="route-active-badge">Activa</span>' : ''}
                </div>`;
        });
        info.innerHTML = html;
    }

    window.calcularRuta = function() {
        if (!destCoords) { alert('Por favor escribe y selecciona un destino.'); return; }
        if (!originCoords) {
            if (!navigator.geolocation) { alert('Escribe un origen o activa la geolocalización.'); return; }
            navigator.geolocation.getCurrentPosition(pos => {
                originCoords = [pos.coords.latitude, pos.coords.longitude];
                trazarRuta(originCoords, destCoords);
            }, () => alert('No se pudo obtener tu ubicación.'));
            return;
        }
        trazarRuta(originCoords, destCoords);
    };

    function trazarRuta(origin, dest) {
        if (routingControl) map.removeControl(routingControl);
        selectedRouteIndex = 0;
        allRoutes = [];

        routingControl = L.Routing.control({
            waypoints: [L.latLng(origin[0], origin[1]), L.latLng(dest[0], dest[1])],
            routeWhileDragging: false,
            showAlternatives: true,
            numberOfAlternatives: 2,
            lineOptions: { styles: [{ color: routeColors[0], weight: 6, opacity: 0.9 }] },
            altLineOptions: {
                styles: [
                    { color: routeColors[1], weight: 4, opacity: 0.6, dashArray: '8 4' },
                    { color: routeColors[2], weight: 4, opacity: 0.6, dashArray: '8 4' }
                ]
            },
            createMarker: function(i, wp) {
                return L.marker(wp.latLng).bindPopup(i === 0 ? '🚦 Origen' : '🏁 Destino');
            }
        }).addTo(map);

        routingControl.on('routesfound', function(e) {
            allRoutes = e.routes;
            renderRouteOptions();
            document.getElementById('start-nav-btn').style.display = 'block';
            document.getElementById('clear-route-btn').style.display = 'block';
        });
    }

    window.selectRoute = function(idx) {
        selectedRouteIndex = idx;
        renderRouteOptions();
        if (allRoutes[idx]) {
            map.fitBounds(L.latLngBounds(allRoutes[idx].coordinates).pad(0.15));
        }
    };

    window.iniciarNavegacion = function() {
        if (!navigator.geolocation) { alert('Tu navegador no soporta geolocalización.'); return; }
        document.getElementById('start-nav-btn').style.display = 'none';
        document.getElementById('stop-nav-btn').style.display = 'block';
        document.getElementById('nav-status').style.display = 'block';

        navInterval = setInterval(() => {
            navigator.geolocation.getCurrentPosition(pos => {
                actualizarMiUbicacion(pos.coords.latitude, pos.coords.longitude);
                map.panTo([pos.coords.latitude, pos.coords.longitude]);
            });
        }, 5000);

        navigator.geolocation.getCurrentPosition(pos => {
            actualizarMiUbicacion(pos.coords.latitude, pos.coords.longitude);
            map.setView([pos.coords.latitude, pos.coords.longitude], 16);
        });
    };

    window.finalizarNavegacion = function() {
        if (navInterval) { clearInterval(navInterval); navInterval = null; }
        document.getElementById('stop-nav-btn').style.display = 'none';
        document.getElementById('nav-status').style.display = 'none';
        document.getElementById('start-nav-btn').style.display = 'block';
    };

    window.limpiarRuta = function() {
        finalizarNavegacion();
        if (routingControl) { map.removeControl(routingControl); routingControl = null; }
        allRoutes = [];
        selectedRouteIndex = 0;
        document.getElementById('route-info').style.display = 'none';
        document.getElementById('clear-route-btn').style.display = 'none';
        document.getElementById('start-nav-btn').style.display = 'none';
        document.getElementById('stop-nav-btn').style.display = 'none';
        document.getElementById('nav-status').style.display = 'none';
        document.getElementById('dest-search').value = '';
        document.getElementById('origin-search').value = '';
        destCoords = null;
    };

    cargarBusquedasRecientes();
    setTimeout(() => map.invalidateSize(), 300);
});
</script>

<?php require 'includes/footer.php'; ?>