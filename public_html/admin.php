<?php
session_start();

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.html');
    exit;
}

$isSuperAdmin = !empty($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора</title>
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    />
    <style>
        :root {
            --new: #22c55e;
            --progress: #f59e0b;
            --done: #3b82f6;
            --rejected: #ef4444;
            --bg1: #0f172a;
            --bg2: #1e1b4b;
            --bg3: #0f766e;
            --glass: rgba(255,255,255,0.12);
            --line: rgba(255,255,255,0.16);
            --text: #e5eefc;
            --text-soft: #b9c7de;
            --panel-text: #172033;
            --shadow: 0 18px 50px rgba(0,0,0,0.22);
            --shadow-soft: 0 10px 28px rgba(0,0,0,0.12);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--text);
            font-family: Arial, sans-serif;
            background:
                radial-gradient(circle at 10% 10%, rgba(59,130,246,0.22), transparent 22%),
                radial-gradient(circle at 90% 10%, rgba(139,92,246,0.22), transparent 20%),
                radial-gradient(circle at 70% 80%, rgba(34,197,94,0.18), transparent 18%),
                linear-gradient(135deg, var(--bg1) 0%, var(--bg2) 50%, var(--bg3) 100%);
            padding: 20px;
            overflow-x: hidden;
        }

        .container {
            max-width: 1500px;
            margin: 0 auto;
        }

        .header {
            background: linear-gradient(135deg, rgba(255,255,255,0.18), rgba(255,255,255,0.08));
            border: 1px solid var(--line);
            backdrop-filter: blur(18px);
            color: white;
            padding: 24px;
            border-radius: 24px;
            margin-bottom: 18px;
            box-shadow: var(--shadow);
        }

        .header h1 {
            margin: 0 0 8px;
            font-size: 30px;
            letter-spacing: -0.3px;
        }

        .header-sub {
            color: rgba(255,255,255,0.88);
            font-size: 15px;
        }

        .topbar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .btn {
            border: none;
            border-radius: 14px;
            padding: 12px 16px;
            cursor: pointer;
            color: white;
            font-weight: bold;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.18s ease, filter 0.18s ease, box-shadow 0.18s ease;
            box-shadow: 0 10px 20px rgba(0,0,0,0.16);
        }

        .btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.03);
        }

        .btn-refresh { background: linear-gradient(135deg, #16a34a, #22c55e); }
        .btn-export { background: linear-gradient(135deg, #f59e0b, #fb923c); }
        .btn-logout { background: linear-gradient(135deg, #dc2626, #ef4444); }
        .btn-tg { background: linear-gradient(135deg, #229ED9, #1b7db0); }
        .btn-hotline { background: linear-gradient(135deg, #0891b2, #06b6d4); }

        .message {
            margin-bottom: 18px;
            padding: 14px 16px;
            border-radius: 16px;
            line-height: 1.5;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.14);
        }

        .success {
            background: rgba(34,197,94,0.16);
            color: #dcfce7;
        }

        .error {
            background: rgba(239,68,68,0.16);
            color: #fee2e2;
        }

        .info {
            background: rgba(59,130,246,0.16);
            color: #dbeafe;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .stat {
            background: linear-gradient(180deg, rgba(255,255,255,0.16), rgba(255,255,255,0.10));
            backdrop-filter: blur(14px);
            border: 1px solid var(--line);
            padding: 18px;
            border-radius: 20px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 30px rgba(0,0,0,0.16);
        }

        .stat-label {
            color: var(--text-soft);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .stat .num {
            font-size: 30px;
            font-weight: 900;
            margin-top: 8px;
            color: white;
        }

        .tools-panel,
        .box {
            background: linear-gradient(180deg, rgba(255,255,255,0.16), rgba(255,255,255,0.09));
            backdrop-filter: blur(16px);
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 18px;
            margin-bottom: 18px;
            box-shadow: var(--shadow-soft);
        }

        .box h2,
        .tools-panel h2 {
            margin: 0 0 14px;
            font-size: 20px;
            color: white;
        }

        .toolbar-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 12px;
        }

        .tool-input,
        .tool-select {
            width: 100%;
            border: 1px solid rgba(255,255,255,0.16);
            background: rgba(255,255,255,0.12);
            color: white;
            border-radius: 14px;
            padding: 13px 14px;
            outline: none;
            font-size: 14px;
        }

        .tool-input::placeholder {
            color: rgba(255,255,255,0.68);
        }

        .tool-select option {
            color: #111827;
        }

        #problemMap {
            width: 100%;
            height: 420px;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.14);
            box-shadow: 0 10px 24px rgba(0,0,0,0.12);
        }

        .zones-widget {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 12px;
        }

        .zone-card {
            background: rgba(255,255,255,0.96);
            color: var(--panel-text);
            border-radius: 18px;
            padding: 14px;
            box-shadow: 0 10px 24px rgba(0,0,0,0.10);
            border: 1px solid rgba(15,23,42,0.06);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .zone-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(0,0,0,0.14);
        }

        .zone-head {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .zone-title {
            font-size: 15px;
            font-weight: 800;
            line-height: 1.35;
            color: #111827;
        }

        .zone-badge {
            font-size: 11px;
            font-weight: 800;
            padding: 5px 9px;
            border-radius: 999px;
            color: white;
            white-space: nowrap;
        }

        .badge-new { background: var(--new); }
        .badge-in_progress { background: var(--progress); }
        .badge-completed { background: var(--done); }
        .badge-rejected { background: var(--rejected); }

        .zone-line {
            margin: 5px 0;
            font-size: 13px;
            line-height: 1.4;
            color: #334155;
        }

        .zone-meta {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .zone-pill {
            background: #eef2ff;
            color: #334155;
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 800;
        }

        .user-card {
            background: rgba(255,255,255,0.94);
            color: var(--panel-text);
            border: 1px solid rgba(15,23,42,0.06);
            border-radius: 16px;
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 10px 22px rgba(0,0,0,0.08);
        }

        .user-card p {
            margin: 6px 0;
            font-size: 14px;
            line-height: 1.45;
        }

        .user-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .user-btn {
            border: none;
            border-radius: 10px;
            padding: 10px 12px;
            color: white;
            font-weight: bold;
            cursor: pointer;
            font-size: 13px;
            transition: transform 0.18s ease, filter 0.18s ease;
        }

        .user-btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
        }

        .user-approve { background: linear-gradient(135deg, #16a34a, #22c55e); }
        .user-reject { background: linear-gradient(135deg, #dc2626, #ef4444); }
        .user-pending { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
        .user-delete { background: linear-gradient(135deg, #7f1d1d, #991b1b); }

        .requests {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 18px;
        }

        .card {
            background: rgba(255,255,255,0.97);
            color: var(--panel-text);
            border-radius: 20px;
            padding: 16px;
            box-shadow: 0 10px 24px rgba(0,0,0,0.10);
            border: 2px solid transparent;
            transition: box-shadow 0.18s ease, transform 0.18s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(0,0,0,0.14);
        }

        .card.status-new { border-color: var(--new); }
        .card.status-in_progress { border-color: var(--progress); }
        .card.status-completed { border-color: var(--done); }
        .card.status-rejected { border-color: var(--rejected); }

        .card-top {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }

        .card-id {
            font-weight: 900;
            font-size: 16px;
            letter-spacing: 1px;
            color: #111827;
        }

        .card-status {
            font-size: 12px;
            padding: 6px 10px;
            border-radius: 999px;
            color: white;
            font-weight: 900;
        }

        .field {
            margin: 7px 0;
            font-size: 14px;
            line-height: 1.4;
            color: #334155;
        }

        .field strong {
            display: inline-block;
            min-width: 112px;
            color: #111827;
        }

        .problem {
            background: #f8fafc;
            border-radius: 12px;
            padding: 10px 12px;
            margin-top: 8px;
            font-size: 14px;
            line-height: 1.5;
            border: 1px solid #e5e7eb;
        }

        .photo {
            margin-top: 10px;
        }

        .photo img {
            width: 100%;
            max-height: 170px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #ddd;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }

        .comment-box {
            margin-top: 10px;
            background: #fff7ed;
            border: 1px solid #fdba74;
            border-radius: 12px;
            padding: 10px;
            font-size: 14px;
            line-height: 1.45;
        }

        .notify-box {
            margin-top: 10px;
            background: #eff6ff;
            border: 1px solid #93c5fd;
            border-radius: 12px;
            padding: 10px;
            font-size: 14px;
            line-height: 1.45;
        }

        .statuses {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 12px;
        }

        .status-btn {
            border: none;
            border-radius: 10px;
            padding: 10px;
            color: white;
            font-weight: 800;
            cursor: pointer;
            font-size: 13px;
            transition: transform 0.18s ease, filter 0.18s ease;
        }

        .status-btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
        }

        .new { background: linear-gradient(135deg, #16a34a, #22c55e); }
        .in_progress { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
        .completed { background: linear-gradient(135deg, #2563eb, #3b82f6); }
        .rejected { background: linear-gradient(135deg, #dc2626, #ef4444); }

        .actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        .delete-btn { background: linear-gradient(135deg, #ef4444, #f87171); }
        .info-btn { background: linear-gradient(135deg, #475569, #64748b); }
        .comment-btn { background: linear-gradient(135deg, #7c3aed, #8b5cf6); }
        .support-btn { background: linear-gradient(135deg, #0891b2, #06b6d4); }

        .empty {
            background: rgba(255,255,255,0.12);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 25px;
            text-align: center;
            color: var(--text-soft);
        }

        .map-link,
        .popup-link {
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }

        .comment-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(5px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 20px;
        }

        .comment-modal-overlay.open {
            display: flex;
        }

        .comment-modal {
            width: 100%;
            max-width: 560px;
            background: rgba(255,255,255,0.98);
            border-radius: 22px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.26);
            overflow: hidden;
            animation: commentModalIn 0.22s ease;
        }

        @keyframes commentModalIn {
            from { opacity: 0; transform: translateY(10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .comment-modal-header {
            padding: 18px 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .comment-modal-header h3 {
            margin: 0 0 6px;
            font-size: 21px;
        }

        .comment-modal-header p {
            margin: 0;
            font-size: 13px;
            opacity: 0.95;
        }

        .comment-modal-body {
            padding: 20px;
        }

        .comment-modal-label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #334155;
        }

        .comment-modal-textarea {
            width: 100%;
            min-height: 160px;
            resize: vertical;
            border: 1.5px solid #dbe2ea;
            border-radius: 14px;
            padding: 14px;
            font-size: 15px;
            outline: none;
            font-family: Arial, sans-serif;
            line-height: 1.5;
        }

        .comment-modal-textarea:focus {
            border-color: #6c63ff;
            box-shadow: 0 0 0 4px rgba(108, 99, 255, 0.12);
        }

        .comment-modal-hint {
            margin-top: 8px;
            font-size: 13px;
            color: #64748b;
            line-height: 1.4;
        }

        .comment-modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 18px;
        }

        .comment-modal-btn {
            border: none;
            border-radius: 12px;
            padding: 11px 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.18s ease, filter 0.18s ease;
        }

        .comment-modal-btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
        }

        .comment-modal-cancel {
            background: #e5e7eb;
            color: #1f2937;
        }

        .comment-modal-save {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        @media (max-width: 900px) {
            .toolbar-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 600px) {
            .requests,
            .zones-widget,
            .statuses {
                grid-template-columns: 1fr;
            }

            #problemMap {
                height: 320px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Панель администратора</h1>
        <div class="header-sub">
            Вы вошли как:
            <strong><?php echo htmlspecialchars($_SESSION['admin_login'], ENT_QUOTES, 'UTF-8'); ?></strong>
            <?php if ($isSuperAdmin): ?> — главный администратор<?php endif; ?>
        </div>
    </div>

    <div class="topbar">
        <button class="btn btn-refresh" onclick="refreshAll()">⟳ Обновить</button>
        <button class="btn btn-export" onclick="exportData()">⬇ Экспорт JSON</button>
        <a href="https://t.me/Predlozhkabymak_bot" target="_blank" class="btn btn-tg">✈ Техподдержка TG</a>
        <a href="tel:+78001234567" class="btn btn-hotline">☎ Горячая линия</a>
        <button class="btn btn-logout" onclick="window.location.href='logout.php'">⇥ Выйти</button>
    </div>

    <div id="message"></div>

    <div class="stats">
        <div class="stat">
            <div class="stat-label">Всего</div>
            <div class="num" id="total">0</div>
        </div>
        <div class="stat">
            <div class="stat-label">Новых</div>
            <div class="num" id="newCount">0</div>
        </div>
        <div class="stat">
            <div class="stat-label">В работе</div>
            <div class="num" id="progressCount">0</div>
        </div>
        <div class="stat">
            <div class="stat-label">Завершено</div>
            <div class="num" id="completedCount">0</div>
        </div>
        <div class="stat">
            <div class="stat-label">Отклонено</div>
            <div class="num" id="rejectedCount">0</div>
        </div>
    </div>

    <div class="tools-panel">
        <h2>Поиск и фильтры</h2>
        <div class="toolbar-grid">
            <input
                type="text"
                id="searchInput"
                class="tool-input"
                placeholder="Поиск по адресу, категории, номеру заявки, имени..."
                oninput="applyFilters()"
            >
            <select id="statusFilter" class="tool-select" onchange="applyFilters()">
                <option value="all">Все статусы</option>
                <option value="new">Новая</option>
                <option value="in_progress">В работе</option>
                <option value="completed">Завершена</option>
                <option value="rejected">Отклонена</option>
            </select>
            <select id="sortFilter" class="tool-select" onchange="applyFilters()">
                <option value="latest">Сначала новые</option>
                <option value="duplicates">Сначала проблемные</option>
                <option value="oldest">Сначала старые</option>
            </select>
        </div>
    </div>

    <?php if ($isSuperAdmin): ?>
    <div class="box">
        <h2>Заявки на регистрацию</h2>
        <div id="usersList">Загрузка...</div>
    </div>
    <?php endif; ?>

    <div class="box">
        <h2>Карта проблемных мест</h2>
        <div id="problemMap"></div>
    </div>

    <div class="box">
        <h2>Проблемные места</h2>
        <div id="zonesList" class="zones-widget">Загрузка...</div>
    </div>

    <div id="requests" class="requests"></div>
</div>

<div class="comment-modal-overlay" id="commentModalOverlay">
    <div class="comment-modal">
        <div class="comment-modal-header">
            <h3>Комментарий администратора</h3>
            <p>Добавьте пояснение по заявке</p>
        </div>

        <div class="comment-modal-body">
            <label class="comment-modal-label" for="commentModalTextarea">Текст комментария</label>
            <textarea
                id="commentModalTextarea"
                class="comment-modal-textarea"
                placeholder="Например: Заявка передана в работу, выезд бригады запланирован на ближайшие дни."
            ></textarea>

            <div class="comment-modal-hint">
                Комментарий будет виден в статусе заявки и в панели администратора.
            </div>

            <div class="comment-modal-actions">
                <button type="button" class="comment-modal-btn comment-modal-cancel" onclick="closeCommentModal()">
                    Отмена
                </button>
                <button type="button" class="comment-modal-btn comment-modal-save" onclick="saveCommentModal()">
                    Сохранить
                </button>
            </div>
        </div>
    </div>
</div>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>

<script>
let allRequests = [];
let filteredRequests = [];
let currentCommentRequestId = null;
let problemMap = null;
let problemMarkers = null;

function showMessage(type, html) {
    document.getElementById('message').innerHTML = '<div class="message ' + type + '">' + html + '</div>';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text ?? '');
    return div.innerHTML;
}

function escapeAttr(text) {
    return String(text ?? '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function escapeJs(text) {
    return String(text ?? '')
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '\\"')
        .replace(/\n/g, '\\n')
        .replace(/\r/g, '\\r');
}

function getStatusLabel(status) {
    const map = {
        new: 'Новая',
        in_progress: 'В работе',
        completed: 'Завершена',
        rejected: 'Отклонена'
    };
    return map[status] || status;
}

function formatRequestNumber(id) {
    const value = String(id).padStart(6, '0');
    return 'REQ-' + value.slice(0, 3) + '-' + value.slice(3);
}

function normalizeText(value) {
    return String(value || '').trim().toLowerCase().replace(/\s+/g, ' ');
}

function initMap() {
    if (problemMap) return;

    problemMap = L.map('problemMap').setView([55.751244, 37.618423], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(problemMap);

    problemMarkers = L.layerGroup().addTo(problemMap);

    setTimeout(() => {
        problemMap.invalidateSize();
    }, 200);
}

function renderMap(data) {
    initMap();
    problemMarkers.clearLayers();

    const points = data.filter(item =>
        item.latitude !== null && item.latitude !== '' &&
        item.longitude !== null && item.longitude !== '' &&
        !isNaN(parseFloat(item.latitude)) &&
        !isNaN(parseFloat(item.longitude))
    );

    if (!points.length) {
        problemMap.setView([55.751244, 37.618423], 5);
        return;
    }

    const bounds = [];

    points.forEach(item => {
        const lat = parseFloat(item.latitude);
        const lng = parseFloat(item.longitude);

        const marker = L.marker([lat, lng]).addTo(problemMarkers);
        bounds.push([lat, lng]);

        marker.bindPopup(`
            <div style="min-width:220px;">
                <strong>${escapeHtml(item.request_number || formatRequestNumber(item.id))}</strong><br>
                <div style="margin-top:6px;"><strong>Адрес:</strong> ${escapeHtml(item.address || '')}</div>
                <div style="margin-top:4px;"><strong>Категория:</strong> ${escapeHtml(item.category || 'Не указана')}</div>
                <div style="margin-top:4px;"><strong>Статус:</strong> ${escapeHtml(getStatusLabel(item.status || ''))}</div>
                <div style="margin-top:8px;">
                    <a href="#request-${escapeAttr(item.id)}" class="popup-link" onclick="focusRequest('${escapeJs(item.id)}')">Открыть заявку</a>
                </div>
            </div>
        `);
    });

    if (bounds.length === 1) {
        problemMap.setView(bounds[0], 15);
    } else {
        problemMap.fitBounds(bounds, { padding: [30, 30] });
    }

    setTimeout(() => {
        problemMap.invalidateSize();
    }, 100);
}

function focusRequest(id) {
    const el = document.getElementById('request-' + id);
    if (!el) return;

    setTimeout(() => {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.style.boxShadow = '0 0 0 4px rgba(59,130,246,0.35), 0 14px 28px rgba(0,0,0,0.14)';
        setTimeout(() => {
            el.style.boxShadow = '';
        }, 1800);
    }, 150);
}

function buildZones(requests) {
    const map = new Map();

    requests.forEach(item => {
        const address = normalizeText(item.address);
        const category = normalizeText(item.category || 'Не указана');
        const problem = normalizeText(item.problem);
        const shortProblem = problem.slice(0, 120);
        const key = `${address}|||${category}|||${shortProblem}`;

        if (!map.has(key)) {
            map.set(key, {
                address: item.address || '',
                category: item.category || 'Не указана',
                problem: item.problem || '',
                status: item.status || 'new',
                duplicate_count: Number(item.duplicate_count || 1),
                support_count: Number(item.support_count || 0),
                count_requests: 1,
                updated_at: item.updated_at || item.created_at || '',
                request_numbers: [item.request_number || formatRequestNumber(item.id)]
            });
        } else {
            const zone = map.get(key);
            zone.count_requests += 1;
            zone.duplicate_count += Number(item.duplicate_count || 1);
            zone.support_count += Number(item.support_count || 0);
            zone.request_numbers.push(item.request_number || formatRequestNumber(item.id));

            if ((item.updated_at || '') > zone.updated_at) {
                zone.updated_at = item.updated_at || zone.updated_at;
                zone.status = item.status || zone.status;
            }
        }
    });

    return Array.from(map.values()).sort((a, b) => {
        const weightA = a.duplicate_count + a.support_count + a.count_requests;
        const weightB = b.duplicate_count + b.support_count + b.count_requests;
        return weightB - weightA;
    }).slice(0, 8);
}

async function loadRequests() {
    try {
        showMessage('info', 'Загрузка заявок...');
        const response = await fetch('get_requests.php', { cache: 'no-store' });
        const text = await response.text();

        if (!text.trim()) {
            throw new Error('Пустой ответ от get_requests.php');
        }

        const data = JSON.parse(text);

        if (!Array.isArray(data)) {
            throw new Error(data.error || 'Ошибка загрузки заявок');
        }

        allRequests = data.map(item => ({
            ...item,
            request_number: item.request_number || formatRequestNumber(item.id)
        }));

        renderStats(allRequests);
        applyFilters();
        showMessage(allRequests.length ? 'success' : 'info', allRequests.length ? 'Заявки загружены' : 'Заявок пока нет');
    } catch (e) {
        showMessage('error', 'Ошибка: ' + escapeHtml(e.message));
    }
}

function applyFilters() {
    const query = normalizeText(document.getElementById('searchInput').value);
    const status = document.getElementById('statusFilter').value;
    const sort = document.getElementById('sortFilter').value;

    filteredRequests = allRequests.filter(item => {
        const haystack = normalizeText([
            item.request_number,
            item.fullname,
            item.phone,
            item.category,
            item.address,
            item.problem
        ].join(' '));

        const queryOk = !query || haystack.includes(query);
        const statusOk = status === 'all' || item.status === status;
        return queryOk && statusOk;
    });

    filteredRequests.sort((a, b) => {
        if (sort === 'duplicates') {
            return Number(b.duplicate_count || 1) - Number(a.duplicate_count || 1);
        }
        if (sort === 'oldest') {
            return String(a.created_at || '').localeCompare(String(b.created_at || ''));
        }
        return String(b.created_at || '').localeCompare(String(a.created_at || ''));
    });

    renderMap(filteredRequests);
    renderZones(filteredRequests);
    renderRequests(filteredRequests);
}

<?php if ($isSuperAdmin): ?>
async function loadUsers() {
    const usersList = document.getElementById('usersList');

    try {
        const response = await fetch('get_users.php', { cache: 'no-store' });
        const text = await response.text();

        if (!text.trim()) {
            usersList.innerHTML = 'Пустой ответ от get_users.php';
            return;
        }

        const data = JSON.parse(text);

        if (!Array.isArray(data)) {
            usersList.innerHTML = escapeHtml(data.error || 'Ошибка загрузки пользователей');
            return;
        }

        if (!data.length) {
            usersList.innerHTML = 'Пользователей пока нет';
            return;
        }

        usersList.innerHTML = data.map(user => `
            <div class="user-card">
                <p><strong>ID:</strong> ${escapeHtml(user.id)}</p>
                <p><strong>ФИО:</strong> ${escapeHtml(user.fullname || '')}</p>
                <p><strong>Телефон:</strong> ${escapeHtml(user.phone || '')}</p>
                <p><strong>Email:</strong> ${escapeHtml(user.email || '')}</p>
                <p><strong>Логин:</strong> ${escapeHtml(user.login || '')}</p>
                <p><strong>Роль:</strong> ${escapeHtml(user.role || 'admin')}</p>
                <p><strong>Статус:</strong> ${escapeHtml(user.status || '')}</p>
                <p><strong>Комментарий:</strong> ${escapeHtml(user.admin_comment || 'Нет')}</p>
                <p><strong>Создан:</strong> ${escapeHtml(user.created_at || '')}</p>

                <div class="user-actions">
                    <button class="user-btn user-approve" onclick="updateUserStatus('${escapeJs(user.id)}', 'approved')">Одобрить</button>
                    <button class="user-btn user-reject" onclick="updateUserStatus('${escapeJs(user.id)}', 'rejected')">Отклонить</button>
                    <button class="user-btn user-pending" onclick="updateUserStatus('${escapeJs(user.id)}', 'pending')">Ожидание</button>
                    <button class="user-btn user-delete" onclick="deleteUser('${escapeJs(user.id)}')">Удалить</button>
                </div>
            </div>
        `).join('');
    } catch (e) {
        usersList.innerHTML = 'Ошибка: ' + escapeHtml(e.message);
    }
}

async function updateUserStatus(id, status) {
    const comment = prompt('Комментарий администратора (необязательно):', '') ?? '';

    try {
        const formData = new FormData();
        formData.append('id', id);
        formData.append('status', status);
        formData.append('admin_comment', comment);

        const response = await fetch('api/update_user_status.php', {
            method: 'POST',
            body: formData
        });

        const text = await response.text();

        if (!text.trim()) {
            throw new Error('Пустой ответ от update_user_status.php');
        }

        const result = JSON.parse(text);

        if (!result.success) {
            throw new Error(result.error || 'Не удалось изменить статус пользователя');
        }

        showMessage('success', 'Статус пользователя обновлён');
        loadUsers();
    } catch (e) {
        showMessage('error', 'Ошибка: ' + escapeHtml(e.message));
    }
}

async function deleteUser(id) {
    if (!confirm('Удалить заявку на регистрацию этого пользователя?')) return;

    try {
        const formData = new FormData();
        formData.append('id', id);

        const response = await fetch('api/delete_user.php', {
            method: 'POST',
            body: formData
        });

        const text = await response.text();

        if (!text.trim()) {
            throw new Error('Пустой ответ от delete_user.php');
        }

        const result = JSON.parse(text);

        if (!result.success) {
            throw new Error(result.error || 'Не удалось удалить пользователя');
        }

        showMessage('success', 'Заявка на регистрацию удалена');
        loadUsers();
    } catch (e) {
        showMessage('error', 'Ошибка: ' + escapeHtml(e.message));
    }
}
<?php endif; ?>

function renderStats(data) {
    document.getElementById('total').textContent = data.length;
    document.getElementById('newCount').textContent = data.filter(r => r.status === 'new').length;
    document.getElementById('progressCount').textContent = data.filter(r => r.status === 'in_progress').length;
    document.getElementById('completedCount').textContent = data.filter(r => r.status === 'completed').length;
    document.getElementById('rejectedCount').textContent = data.filter(r => r.status === 'rejected').length;
}

function renderZones(data) {
    const zonesList = document.getElementById('zonesList');
    const zones = buildZones(data);

    if (!zones.length) {
        zonesList.innerHTML = '<div class="empty">Нет групп проблемных мест</div>';
        return;
    }

    zonesList.innerHTML = zones.map(zone => `
        <div class="zone-card">
            <div class="zone-head">
                <div class="zone-title">${escapeHtml(zone.address)}</div>
                <div class="zone-badge badge-${escapeAttr(zone.status)}">${escapeHtml(getStatusLabel(zone.status))}</div>
            </div>

            <div class="zone-line"><strong>Категория:</strong> ${escapeHtml(zone.category)}</div>
            <div class="zone-line"><strong>Проблема:</strong> ${escapeHtml(zone.problem.length > 90 ? zone.problem.slice(0, 90) + '...' : zone.problem)}</div>

            <div class="zone-meta">
                <div class="zone-pill">Заявок: ${escapeHtml(zone.count_requests)}</div>
                <div class="zone-pill">Повторов: ${escapeHtml(zone.duplicate_count)}</div>
                <div class="zone-pill">Подтв.: ${escapeHtml(zone.support_count)}</div>
            </div>

            <div class="zone-line" style="margin-top:10px;">
                <strong>Последний апдейт:</strong> ${escapeHtml(zone.updated_at || '—')}
            </div>
        </div>
    `).join('');
}

function renderRequests(data) {
    const box = document.getElementById('requests');

    if (!data.length) {
        box.innerHTML = '<div class="empty">Нет заявок для отображения</div>';
        return;
    }

    box.innerHTML = data.map(item => `
        <div class="card status-${escapeAttr(item.status)}" id="request-${escapeAttr(item.id)}">
            <div class="card-top">
                <div class="card-id">${escapeHtml(item.request_number)}</div>
                <div class="card-status badge-${escapeAttr(item.status)}">${escapeHtml(getStatusLabel(item.status))}</div>
            </div>

            <div class="field"><strong>Имя:</strong> ${escapeHtml(item.fullname || '')}</div>
            <div class="field"><strong>Телефон:</strong> ${escapeHtml(item.phone || '')}</div>
            <div class="field"><strong>Категория:</strong> ${escapeHtml(item.category || 'Не указана')}</div>
            <div class="field"><strong>Адрес:</strong> ${escapeHtml(item.address || '')}</div>
            <div class="field"><strong>Повторов:</strong> ${escapeHtml(item.duplicate_count || '1')}</div>
            <div class="field"><strong>Подтверждений:</strong> ${escapeHtml(item.support_count || '0')}</div>
            <div class="field"><strong>Создано:</strong> ${escapeHtml(item.created_at || '')}</div>

            ${item.latitude && item.longitude ? `
                <div class="field">
                    <strong>Карта:</strong>
                    <a class="map-link" href="https://maps.google.com/?q=${escapeAttr(item.latitude)},${escapeAttr(item.longitude)}" target="_blank">Открыть на карте</a>
                </div>
            ` : ''}

            <div class="problem">
                <strong>Проблема:</strong><br>
                ${escapeHtml(item.problem || '')}
            </div>

            ${item.notify_text ? `
                <div class="notify-box">
                    <strong>Уведомление:</strong><br>
                    ${escapeHtml(item.notify_text)}
                </div>
            ` : ''}

            ${item.admin_comment ? `
                <div class="comment-box">
                    <strong>Комментарий администратора:</strong><br>
                    ${escapeHtml(item.admin_comment)}
                </div>
            ` : ''}

            ${item.photo ? `
                <div class="photo">
                    <img src="${escapeAttr(item.photo)}" alt="Фото" onclick="window.open('${escapeJs(item.photo)}', '_blank')">
                </div>
            ` : ''}

            <div class="statuses">
                <button class="status-btn new" onclick="updateStatus('${escapeJs(item.id)}', 'new')">Новая</button>
                <button class="status-btn in_progress" onclick="updateStatus('${escapeJs(item.id)}', 'in_progress')">В работе</button>
                <button class="status-btn completed" onclick="updateStatus('${escapeJs(item.id)}', 'completed')">Завершена</button>
                <button class="status-btn rejected" onclick="updateStatus('${escapeJs(item.id)}', 'rejected')">Отклонена</button>
            </div>

            <div class="actions">
                <button class="btn info-btn" onclick="showDetails('${escapeJs(item.id)}')">Подробнее</button>
                <button class="btn comment-btn" onclick="editComment('${escapeJs(item.id)}')">Комментарий</button>
                <button class="btn support-btn" onclick="addSupport('${escapeJs(item.id)}')">Подтвердить</button>
                <button class="btn delete-btn" onclick="deleteRequest('${escapeJs(item.id)}')">Удалить</button>
            </div>
        </div>
    `).join('');
}

async function updateStatus(id, status) {
    try {
        const formData = new FormData();
        formData.append('id', id);
        formData.append('status', status);

        const response = await fetch('api/update_status.php', {
            method: 'POST',
            body: formData
        });

        const text = await response.text();

        if (!text.trim()) {
            throw new Error('Пустой ответ от update_status.php');
        }

        const result = JSON.parse(text);

        if (!result.success) {
            throw new Error(result.error || 'Не удалось обновить статус');
        }

        showMessage('success', 'Статус обновлён');
        loadRequests();
    } catch (e) {
        showMessage('error', 'Ошибка: ' + escapeHtml(e.message));
    }
}

async function deleteRequest(id) {
    if (!confirm('Удалить заявку?')) return;

    try {
        const formData = new FormData();
        formData.append('id', id);

        const response = await fetch('api/delete_request.php', {
            method: 'POST',
            body: formData
        });

        const text = await response.text();

        if (!text.trim()) {
            throw new Error('Пустой ответ от delete_request.php');
        }

        const result = JSON.parse(text);

        if (!result.success) {
            throw new Error(result.error || 'Не удалось удалить заявку');
        }

        showMessage('success', 'Заявка удалена');
        loadRequests();
    } catch (e) {
        showMessage('error', 'Ошибка: ' + escapeHtml(e.message));
    }
}

function editComment(id) {
    currentCommentRequestId = id;

    const item = allRequests.find(x => String(x.id) === String(id));
    const textarea = document.getElementById('commentModalTextarea');
    const overlay = document.getElementById('commentModalOverlay');

    textarea.value = item && item.admin_comment ? item.admin_comment : '';
    overlay.classList.add('open');

    setTimeout(() => {
        textarea.focus();
        textarea.setSelectionRange(textarea.value.length, textarea.value.length);
    }, 30);
}

function closeCommentModal() {
    currentCommentRequestId = null;
    document.getElementById('commentModalOverlay').classList.remove('open');
}

async function saveCommentModal() {
    if (!currentCommentRequestId) return;

    const comment = document.getElementById('commentModalTextarea').value.trim();

    try {
        const formData = new FormData();
        formData.append('id', currentCommentRequestId);
        formData.append('admin_comment', comment);

        const response = await fetch('api/update_comment.php', {
            method: 'POST',
            body: formData
        });

        const text = await response.text();

        if (!text.trim()) {
            throw new Error('Пустой ответ от update_comment.php');
        }

        const result = JSON.parse(text);

        if (!result.success) {
            throw new Error(result.error || 'Не удалось сохранить комментарий');
        }

        closeCommentModal();
        showMessage('success', 'Комментарий сохранён');
        loadRequests();
    } catch (e) {
        showMessage('error', 'Ошибка: ' + escapeHtml(e.message));
    }
}

async function addSupport(id) {
    try {
        const formData = new FormData();
        formData.append('request_id', id);

        const response = await fetch('support_request.php', {
            method: 'POST',
            body: formData
        });

        const text = await response.text();

        if (!text.trim()) {
            throw new Error('Пустой ответ от support_request.php');
        }

        const result = JSON.parse(text);

        if (!result.success) {
            throw new Error(result.error || 'Не удалось подтвердить проблему');
        }

        showMessage('success', result.message || 'Подтверждение добавлено');
        loadRequests();
    } catch (e) {
        showMessage('error', 'Ошибка: ' + escapeHtml(e.message));
    }
}

function showDetails(id) {
    const item = allRequests.find(x => String(x.id) === String(id));
    if (!item) return;

    showMessage(
        'info',
        '<strong>Номер заявки:</strong> ' + escapeHtml(item.request_number) + '<br>' +
        '<strong>Имя:</strong> ' + escapeHtml(item.fullname || '') + '<br>' +
        '<strong>Телефон:</strong> ' + escapeHtml(item.phone || '') + '<br>' +
        '<strong>Категория:</strong> ' + escapeHtml(item.category || 'Не указана') + '<br>' +
        '<strong>Адрес:</strong> ' + escapeHtml(item.address || '') + '<br>' +
        '<strong>Проблема:</strong> ' + escapeHtml(item.problem || '') + '<br>' +
        '<strong>Статус:</strong> ' + escapeHtml(getStatusLabel(item.status || '')) + '<br>' +
        '<strong>Повторов:</strong> ' + escapeHtml(item.duplicate_count || '1') + '<br>' +
        '<strong>Подтверждений:</strong> ' + escapeHtml(item.support_count || '0') + '<br>' +
        '<strong>Комментарий:</strong> ' + escapeHtml(item.admin_comment || 'Нет комментария') + '<br>' +
        '<strong>Уведомление:</strong> ' + escapeHtml(item.notify_text || 'Нет уведомлений') + '<br>' +
        '<strong>Геометка:</strong> ' + escapeHtml((item.latitude || '') + ' ' + (item.longitude || '')) + '<br>' +
        '<strong>Создано:</strong> ' + escapeHtml(item.created_at || '')
    );
}

function exportData() {
    const blob = new Blob([JSON.stringify(filteredRequests.length ? filteredRequests : allRequests, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'requests.json';
    a.click();
    URL.revokeObjectURL(url);
}

function refreshAll() {
    loadRequests();
    <?php if ($isSuperAdmin): ?>
    loadUsers();
    <?php endif; ?>
}

document.addEventListener('click', function(event) {
    const overlay = document.getElementById('commentModalOverlay');
    if (!overlay.classList.contains('open')) return;

    if (event.target === overlay) {
        closeCommentModal();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeCommentModal();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    initMap();
    loadRequests();
    <?php if ($isSuperAdmin): ?>
    loadUsers();
    <?php endif; ?>
});
</script>
</body>
</html>