<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$clock_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!hasClockAccess($pdo, $clock_id)) {
    die("Bạn không có quyền truy cập đồng hồ này!");
}

$stmt = $pdo->prepare("SELECT * FROM clocks WHERE id = ?");
$stmt->execute([$clock_id]);
$clock = $stmt->fetch();

include __DIR__ . '/includes/header.php';
?>

<!-- STYLE TÙY CHỈNH NÂNG CẤP GIAO DIỆN -->
<style>
/* Hiệu ứng Skeleton Loading */
.skeleton {
    background: linear-gradient(90deg, #f1f5f9 25%, #cbd5e1 50%, #f1f5f9 75%);
    background-size: 200% 100%;
    animation: skeleton-loading 1.5s infinite;
    color: transparent !important;
    border-radius: 6px;
    user-select: none;
    display: inline-block;
    min-width: 60px;
}
@keyframes skeleton-loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

/* Thanh Tab Underline Hiện Đại */
.tab-navigation {
    display: flex;
    gap: 10px;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 20px;
    background: var(--card-bg);
    padding: 0 10px;
    border-radius: 12px 12px 0 0;
}
.tab-btn {
    padding: 14px 22px;
    font-size: 15px;
    font-weight: 600;
    color: #64748b;
    background: transparent;
    border: none;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    transition: all 0.25s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}
.tab-btn:hover {
    color: #2563eb;
}
.tab-btn.active {
    color: #2563eb;
    border-bottom-color: #2563eb;
}

/* Nút Chọn Nhanh Số Lần Đọc */
.btn-quick {
    padding: 6px 14px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #334155;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}
.btn-quick:hover {
    background: #e2e8f0;
}
.btn-quick.active {
    background: #2563eb;
    color: #ffffff;
    border-color: #2563eb;
    box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);
}

/* Badge Cảnh Báo */
.badge-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}
.badge-normal { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.badge-alarm-temp { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
.badge-alarm-hum { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
.badge-alarm-both { background: #ffe4e6; color: #9f1239; border: 1px solid #fecdd3; }

/* Phân Trang DataTable */
.pagination-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 18px;
    flex-wrap: wrap;
    gap: 12px;
}
.pagination-controls {
    display: flex;
    gap: 6px;
    align-items: center;
}
.page-btn {
    padding: 6px 12px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    transition: all 0.2s;
}
.page-btn:hover:not(:disabled) {
    background: #f1f5f9;
    color: #1e293b;
}
.page-btn.active {
    background: #2563eb;
    color: #ffffff;
    border-color: #2563eb;
}
.page-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
</style>

<!-- Header Thông Tin -->
<div class="card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
    <div>
        <h2>📈 <?php echo htmlspecialchars($clock['clock_name']); ?> (#<?php echo $clock['id']; ?>)</h2>
        <p style="margin-top: 5px; color: var(--text-muted); font-size: 14px;">
            <?php echo __('last_reading'); ?>: <strong id="lastReadingTime" class="sk-target" style="color: #2563eb;">--</strong>
        </p>
    </div>
    <div>
        <code>API Key: <?php echo $clock['api_key']; ?></code>
    </div>
</div>

<!-- KHỐI GAUGE BÁN NGUYỆT 1/2 VÒNG TRÒN -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; margin-bottom: 22px;">
    
    <!-- GAUGE NHIỆT ĐỘ -->
    <div class="card" style="text-align: center; position: relative;">
        <h3 style="display: flex; align-items: center; justify-content: center; gap: 8px; color: #1e293b; font-size: 1.3rem;">
            <span>🌡️</span> NHIỆT ĐỘ
        </h3>
        
        <div style="position: relative; width: 220px; height: 120px; margin: 15px auto 0 auto;">
            <svg viewBox="0 0 100 55" style="width: 100%; height: 100%;">
                <defs>
                    <linearGradient id="tempGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#10b981" />
                        <stop offset="50%" stop-color="#eab308" />
                        <stop offset="100%" stop-color="#ef4444" />
                    </linearGradient>
                </defs>
                <path d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="#f1f5f9" stroke-width="10" stroke-linecap="round"/>
                <path id="tempArc" d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="url(#tempGradient)" stroke-width="10" stroke-linecap="round"
                      stroke-dasharray="125.66" stroke-dashoffset="125.66" style="transition: stroke-dashoffset 0.6s ease;"/>
            </svg>
        </div>

        <div id="tempValDisplay" class="sk-target" style="font-size: 2.3rem; font-weight: 800; margin-top: -10px;">-- °C</div>
        <div id="tempStatusBox" style="margin-top: 5px; font-weight: 600; font-size: 15px;">
            <span style="color: #059669;">✔️ Bình thường</span>
        </div>

        <hr style="border: 0; border-top: 1px dashed #e2e8f0; margin: 15px 0;">

        <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 10px;">
            Phân tích nhiệt độ <span class="readingsLimitText">100</span> lần đọc gần nhất
        </div>
        <div style="display: flex; justify-content: space-around; text-align: center;">
            <div>
                <div style="font-size: 12px; font-weight: bold;">Thấp nhất</div>
                <div id="minTemp" class="sk-target" style="font-weight: 700; color: #2563eb; font-size: 1.1rem;">-- °C</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: bold;">Cao nhất</div>
                <div id="maxTemp" class="sk-target" style="font-weight: 700; color: #ef4444; font-size: 1.1rem;">-- °C</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: bold;">Trung bình</div>
                <div id="avgTemp" class="sk-target" style="font-weight: 700; color: #475569; font-size: 1.1rem;">-- °C</div>
            </div>
        </div>
    </div>

    <!-- GAUGE ĐỘ ẨM -->
    <div class="card" style="text-align: center; position: relative;">
        <h3 style="display: flex; align-items: center; justify-content: center; gap: 8px; color: #1e293b; font-size: 1.3rem;">
            <span>💧</span> ĐỘ ẨM
        </h3>
        
        <div style="position: relative; width: 220px; height: 120px; margin: 15px auto 0 auto;">
            <svg viewBox="0 0 100 55" style="width: 100%; height: 100%;">
                <defs>
                    <linearGradient id="humGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#38bdf8" />
                        <stop offset="100%" stop-color="#0284c7" />
                    </linearGradient>
                </defs>
                <path d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="#f1f5f9" stroke-width="10" stroke-linecap="round"/>
                <path id="humArc" d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="url(#humGradient)" stroke-width="10" stroke-linecap="round"
                      stroke-dasharray="125.66" stroke-dashoffset="125.66" style="transition: stroke-dashoffset 0.6s ease;"/>
            </svg>
        </div>

        <div id="humValDisplay" class="sk-target" style="font-size: 2.3rem; font-weight: 800; margin-top: -10px;">-- %</div>
        <div id="humStatusBox" style="margin-top: 5px; font-weight: 600; font-size: 15px;">
            <span style="color: #059669;">✔️ Bình thường</span>
        </div>

        <hr style="border: 0; border-top: 1px dashed #e2e8f0; margin: 15px 0;">

        <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 10px;">
            Phân tích độ ẩm <span class="readingsLimitText">100</span> lần đọc gần nhất
        </div>
        <div style="display: flex; justify-content: space-around; text-align: center;">
            <div>
                <div style="font-size: 12px; font-weight: bold;">Thấp nhất</div>
                <div id="minHum" class="sk-target" style="font-weight: 700; color: #2563eb; font-size: 1.1rem;">-- %</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: bold;">Cao nhất</div>
                <div id="maxHum" class="sk-target" style="font-weight: 700; color: #ef4444; font-size: 1.1rem;">-- %</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: bold;">Trung bình</div>
                <div id="avgHum" class="sk-target" style="font-weight: 700; color: #475569; font-size: 1.1rem;">-- %</div>
            </div>
        </div>
    </div>
</div>

<!-- CARD NÚT CHỌN NHANH SỐ LẦN ĐỌC -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <label style="font-size: 14px;"><strong>Số lần đọc gần nhất:</strong></label>
            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                <button class="btn-quick active" onclick="setQuickLimit(100, this)">100</button>
                <button class="btn-quick" onclick="setQuickLimit(200, this)">200</button>
                <button class="btn-quick" onclick="setQuickLimit(300, this)">300</button>
                <button class="btn-quick" onclick="setQuickLimit(500, this)">500</button>
                <button class="btn-quick" onclick="enableCustomLimit(this)">Tùy chọn</button>
            </div>
            <div id="customLimitContainer" style="display: none; align-items: center; gap: 6px;">
                <input type="number" id="limitInput" value="100" style="width: 85px; padding: 6px; border-radius: 6px; border: 1px solid #cbd5e1;">
                <button onclick="updateData(true)" class="btn btn-sm">Áp dụng</button>
            </div>
        </div>
    </div>
</div>

<!-- THANH TAB NAVIGATION PHONG CÁCH UNDERLINE -->
<div class="tab-navigation">
    <button id="btnTabChart" class="tab-btn active" onclick="switchTab('chart')">📈 Biểu đồ Chi tiết</button>
    <button id="btnTabData" class="tab-btn" onclick="switchTab('data')">📋 Nhật ký Dữ liệu</button>
    <button id="btnTabDownload" class="tab-btn" onclick="switchTab('download')">📄 Tải Báo cáo PDF</button>
</div>

<!-- ================= CÁC PHÂN VÙNG TAB ================= -->

<!-- TAB 1: BIỂU ĐỒ -->
<div id="tab-chart" class="tab-content">
    <div class="card">
        <div style="display: flex; flex-direction: column; gap: 25px;">
            <div style="position: relative; height: 260px; width: 100%;">
                <canvas id="tempChart"></canvas>
            </div>
            <div style="position: relative; height: 260px; width: 100%;">
                <canvas id="humChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- TAB 2: NHẬT KÝ DỮ LIỆU (DATATABLE) -->
<div id="tab-data" class="tab-content" style="display: none;">
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 15px; gap: 10px;">
            <h3 style="margin: 0;">📋 Nhật Ký Dữ Liệu Mới Nhất</h3>
            <div style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                <label>Hiển thị:</label>
                <select id="pageSizeSelect" onchange="changePageSize(this.value)" style="padding: 5px 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    <option value="10" selected>10 dòng</option>
                    <option value="25">25 dòng</option>
                    <option value="50">50 dòng</option>
                    <option value="100">100 dòng</option>
                </select>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Cảm biến</th>
                    <th>Vị trí</th>
                    <th>Nhiệt độ (°C)</th>
                    <th>Độ ẩm (%RH)</th>
                    <th>Trạng thái Cảnh báo</th>
                    <th>Thời gian ghi nhận</th>
                </tr>
            </thead>
            <tbody id="tableBody"></tbody>
        </table>

        <!-- THANH PHÂN TRANG -->
        <div id="paginationBox" class="pagination-container"></div>
    </div>
</div>

<!-- TAB 3: TẢI XUỐNG BÁO CÁO PDF -->
<div id="tab-download" class="tab-content" style="display: none;">
    <div class="card">
        <h3>📄 Tải Báo Cáo Bằng File PDF</h3>
        <form action="downloads/download_pdf.php" method="GET" target="_blank" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center; margin-top: 15px;">
            <input type="hidden" name="clock_id" value="<?php echo $clock_id; ?>">
            <div>
                <label style="font-size: 13px; font-weight: bold;">Từ ngày giờ:</label><br>
                <input type="datetime-local" name="startDateTime" value="<?php echo date('Y-m-d\T00:00'); ?>" required style="padding: 7px; border-radius: 6px; border: 1px solid #ccc;">
            </div>
            <div>
                <label style="font-size: 13px; font-weight: bold;">Đến ngày giờ:</label><br>
                <input type="datetime-local" name="endDateTime" value="<?php echo date('Y-m-d\T23:59'); ?>" required style="padding: 7px; border-radius: 6px; border: 1px solid #ccc;">
            </div>
            <div style="margin-top: 18px;">
                <button type="submit" class="btn btn-success">📥 Xuất File PDF</button>
            </div>
        </form>
    </div>
</div>

<script>
const clockId = <?php echo $clock_id; ?>;
let tempChart, humChart;
let rawTableData = [];
let currentPage = 1;
let pageSize = 10;
let isFirstLoad = true;

// 1. CHUYỂN NÚT CHỌN NHANH SỐ LẦN ĐỌC
function setQuickLimit(val, btn) {
    document.querySelectorAll('.btn-quick').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('customLimitContainer').style.display = 'none';
    document.getElementById('limitInput').value = val;
    updateData(true);
}

function enableCustomLimit(btn) {
    document.querySelectorAll('.btn-quick').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('customLimitContainer').style.display = 'inline-flex';
}

// 2. HIỆU ỨNG SKELETON LOADING
function toggleSkeleton(show) {
    const targets = document.querySelectorAll('.sk-target');
    targets.forEach(el => {
        if(show) el.classList.add('skeleton');
        else el.classList.remove('skeleton');
    });
}

// 3. CHUYỂN TAB NAVIGATION
function switchTab(tabName) {
    document.getElementById('tab-chart').style.display = 'none';
    document.getElementById('tab-data').style.display = 'none';
    document.getElementById('tab-download').style.display = 'none';

    document.getElementById('btnTabChart').classList.remove('active');
    document.getElementById('btnTabData').classList.remove('active');
    document.getElementById('btnTabDownload').classList.remove('active');

    if (tabName === 'chart') {
        document.getElementById('tab-chart').style.display = 'block';
        document.getElementById('btnTabChart').classList.add('active');
        if (tempChart && humChart) {
            setTimeout(() => { tempChart.resize(); humChart.resize(); }, 50);
        }
    } else if (tabName === 'data') {
        document.getElementById('tab-data').style.display = 'block';
        document.getElementById('btnTabData').classList.add('active');
    } else if (tabName === 'download') {
        document.getElementById('tab-download').style.display = 'block';
        document.getElementById('btnTabDownload').classList.add('active');
    }
}

// 4. ĐỒNG BỘ CON TRỎ CHUỘT (CROSSHAIR SYNC)
function bindCrosshairSync(sourceChart, targetChart) {
    sourceChart.canvas.addEventListener('mousemove', (e) => {
        const points = sourceChart.getElementsAtEventForMode(e, 'index', { intersect: false }, true);
        if (points.length) {
            const idx = points[0].index;
            targetChart.setActiveElements([{ datasetIndex: 0, index: idx }]);
            targetChart.tooltip.setActiveElements([{ datasetIndex: 0, index: idx }], { x: e.x, y: e.y });
            targetChart.update('none');
        }
    });
    sourceChart.canvas.addEventListener('mouseleave', () => {
        targetChart.setActiveElements([]);
        targetChart.tooltip.setActiveElements([], { x: 0, y: 0 });
        targetChart.update('none');
    });
}

// 5. KHỞI TẠO BIỂU ĐỒ VỚI GIỚI HẠN Y = 2 CHỮ SỐ THẬP PHÂN
const baseOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    interaction: { mode: 'index', intersect: false },
    elements: {
        line: { tension: 0.35, borderWidth: 2 },
        point: { radius: 0, hoverRadius: 6 }
    }
};

function initCharts() {
    const ctxT = document.getElementById('tempChart').getContext('2d');
    tempChart = new Chart(ctxT, { 
        type: 'line', 
        data: { labels: [], datasets: [] }, 
        options: {
            ...baseOptions,
            scales: {
                y: {
                    title: { display: true, text: 'Nhiệt độ (°C)', font: { size: 13, weight: 'bold' }, color: '#1e293b' },
                    ticks: {
                        callback: function(value) { return Number(value).toFixed(2) + ' °C'; }
                    }
                }
            }
        } 
    });

    const ctxH = document.getElementById('humChart').getContext('2d');
    humChart = new Chart(ctxH, { 
        type: 'line', 
        data: { labels: [], datasets: [] }, 
        options: {
            ...baseOptions,
            scales: {
                y: {
                    title: { display: true, text: 'Độ ẩm (%RH)', font: { size: 13, weight: 'bold' }, color: '#1e293b' },
                    ticks: {
                        callback: function(value) { return Number(value).toFixed(2) + ' %'; }
                    }
                }
            }
        } 
    });

    bindCrosshairSync(tempChart, humChart);
    bindCrosshairSync(humChart, tempChart);
}

function setGaugeArc(arcId, val, maxVal) {
    const totalLength = 125.66;
    const clampedVal = Math.min(Math.max(val, 0), maxVal);
    const offset = totalLength - (clampedVal / maxVal) * totalLength;
    document.getElementById(arcId).style.strokeDashoffset = offset;
}

// 6. CẬP NHẬT DỮ LIỆU REALTIME & BIỂU ĐỒ GRADIENT
function updateData(isManual = false) {
    if (isFirstLoad || isManual) toggleSkeleton(true);

    const limit = document.getElementById('limitInput').value;
    document.querySelectorAll('.readingsLimitText').forEach(el => el.innerText = limit);

    fetch(`api/get-clock-data.php?clock_id=${clockId}&limit=${limit}`)
        .then(res => res.json())
        .then(res => {
            if(res.status === 'success' && res.data.length > 0) {
                const data = res.data;
                const latest = data[0];

                document.getElementById('lastReadingTime').innerText = latest.reading_time;
                document.getElementById('tempValDisplay').innerText = parseFloat(latest.temp).toFixed(2) + ' °C';
                document.getElementById('humValDisplay').innerText = parseFloat(latest.hum).toFixed(2) + ' %';

                setGaugeArc('tempArc', latest.temp, 60);
                setGaugeArc('humArc', latest.hum, 100);

                const alarm = parseInt(latest.alarm);
                const hasTempAlarm = (alarm === 1 || alarm === 3);
                const hasHumAlarm  = (alarm === 2 || alarm === 3);

                document.getElementById('tempValDisplay').style.color = hasTempAlarm ? '#dc2626' : '#2563eb';
                document.getElementById('humValDisplay').style.color = hasHumAlarm ? '#dc2626' : '#0284c7';

                document.getElementById('tempStatusBox').innerHTML = hasTempAlarm ? 
                    `<span class="bell-pulse">🔔</span> <strong style="color: #dc2626;">Cảnh Báo Nhiệt Độ!</strong>` : 
                    `<span style="color: #059669;">✔️ Bình thường</span>`;

                document.getElementById('humStatusBox').innerHTML = hasHumAlarm ? 
                    `<span class="bell-pulse">🔔</span> <strong style="color: #dc2626;">Cảnh Báo Độ Ẩm!</strong>` : 
                    `<span style="color: #059669;">✔️ Bình thường</span>`;

                const temps = data.map(d => parseFloat(d.temp));
                const hums = data.map(d => parseFloat(d.hum));
                document.getElementById('minTemp').innerText = Math.min(...temps).toFixed(2) + ' °C';
                document.getElementById('maxTemp').innerText = Math.max(...temps).toFixed(2) + ' °C';
                document.getElementById('avgTemp').innerText = (temps.reduce((a,b)=>a+b,0)/temps.length).toFixed(2) + ' °C';
                
                document.getElementById('minHum').innerText = Math.min(...hums).toFixed(2) + ' %';
                document.getElementById('maxHum').innerText = Math.max(...hums).toFixed(2) + ' %';
                document.getElementById('avgHum').innerText = (hums.reduce((a,b)=>a+b,0)/hums.length).toFixed(2) + ' %';

                const reversed = data.slice().reverse();
                const labels = reversed.map(d => d.reading_time.split(' ')[1]);
                const tempData = reversed.map(d => d.temp);
                const humData  = reversed.map(d => d.hum);
                
                const tempAlarmList = reversed.map(d => (parseInt(d.alarm) === 1 || parseInt(d.alarm) === 3));
                const humAlarmList  = reversed.map(d => (parseInt(d.alarm) === 2 || parseInt(d.alarm) === 3));

                // Cập nhật Biểu đồ Nhiệt độ (Biển đổi màu Đỏ khi Cảnh báo)
                tempChart.data.labels = labels;
                tempChart.data.datasets = [{
                    label: 'Biểu đồ Nhiệt độ (°C)',
                    data: tempData,
                    fill: 'start',
                    segment: {
                        borderColor: ctx => (tempAlarmList[ctx.p0DataIndex] || tempAlarmList[ctx.p1DataIndex]) ? '#ef4444' : '#10b981',
                        backgroundColor: ctx => (tempAlarmList[ctx.p0DataIndex] || tempAlarmList[ctx.p1DataIndex]) ? 'rgba(239, 68, 68, 0.22)' : 'rgba(16, 185, 129, 0.12)'
                    }
                }];
                tempChart.update();

                // Cập nhật Biểu đồ Độ ẩm (Màu xanh dương #0284c7 -> Màu đỏ khi cảnh báo)
                humChart.data.labels = labels;
                humChart.data.datasets = [{
                    label: 'Biểu đồ Độ ẩm (%RH)',
                    data: humData,
                    fill: 'start',
                    segment: {
                        borderColor: ctx => (humAlarmList[ctx.p0DataIndex] || humAlarmList[ctx.p1DataIndex]) ? '#ef4444' : '#0284c7',
                        backgroundColor: ctx => (humAlarmList[ctx.p0DataIndex] || humAlarmList[ctx.p1DataIndex]) ? 'rgba(239, 68, 68, 0.22)' : 'rgba(2, 132, 199, 0.12)'
                    }
                }];
                humChart.update();

                // Cập nhật dữ liệu bảng nhật ký
                rawTableData = data;
                renderTable();
            }
        })
        .finally(() => {
            if (isFirstLoad || isManual) {
                toggleSkeleton(false);
                isFirstLoad = false;
            }
        });
}

// 7. XỬ LÝ DATATABLE (PHÂN TRANG & GIỮ NGUYÊN TRANG ĐANG XEM)
function changePageSize(size) {
    pageSize = parseInt(size);
    currentPage = 1;
    renderTable();
}

function renderTable() {
    const tbody = document.getElementById('tableBody');
    if(!rawTableData || rawTableData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Không có dữ liệu</td></tr>';
        document.getElementById('paginationBox').innerHTML = '';
        return;
    }

    const totalPages = Math.ceil(rawTableData.length / pageSize);
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIdx = (currentPage - 1) * pageSize;
    const endIdx = startIdx + pageSize;
    const pageData = rawTableData.slice(startIdx, endIdx);

    let html = '';
    pageData.forEach(item => {
        const itemAlarm = parseInt(item.alarm);
        let badgeHtml = '';
        if(itemAlarm === 0) badgeHtml = `<span class="badge-chip badge-normal">✔️ Bình thường</span>`;
        else if(itemAlarm === 1) badgeHtml = `<span class="badge-chip badge-alarm-temp">🔥 Cảnh báo Nhiệt độ</span>`;
        else if(itemAlarm === 2) badgeHtml = `<span class="badge-chip badge-alarm-hum">💧 Cảnh báo Độ ẩm</span>`;
        else if(itemAlarm === 3) badgeHtml = `<span class="badge-chip badge-alarm-both">🚨 Cảnh báo Nhiệt & Độ ẩm</span>`;

        const tColor = (itemAlarm === 1 || itemAlarm === 3) ? '#dc2626' : '#2563eb';
        const hColor = (itemAlarm === 2 || itemAlarm === 3) ? '#dc2626' : '#0284c7';

        html += `<tr>
            <td>${item.id}</td>
            <td>${item.sensor_name}</td>
            <td>${item.location}</td>
            <td style="color: ${tColor}; font-weight: bold;">${parseFloat(item.temp).toFixed(2)} °C</td>
            <td style="color: ${hColor}; font-weight: bold;">${parseFloat(item.hum).toFixed(2)} %</td>
            <td>${badgeHtml}</td>
            <td>${item.reading_time}</td>
        </tr>`;
    });
    tbody.innerHTML = html;

    // Render Nút Phân Trang
    let pagHtml = `<div style="font-size: 13px; color: #64748b;">Trang <strong>${currentPage}</strong> / <strong>${totalPages}</strong> (${rawTableData.length} bản ghi)</div>`;
    pagHtml += `<div class="pagination-controls">`;
    pagHtml += `<button class="page-btn" onclick="goToPage(1)" ${currentPage === 1 ? 'disabled' : ''}>«</button>`;
    pagHtml += `<button class="page-btn" onclick="goToPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}>‹</button>`;

    let startP = Math.max(1, currentPage - 2);
    let endP = Math.min(totalPages, currentPage + 2);
    for(let p = startP; p <= endP; p++) {
        pagHtml += `<button class="page-btn ${p === currentPage ? 'active' : ''}" onclick="goToPage(${p})">${p}</button>`;
    }

    pagHtml += `<button class="page-btn" onclick="goToPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}>›</button>`;
    pagHtml += `<button class="page-btn" onclick="goToPage(${totalPages})" ${currentPage === totalPages ? 'disabled' : ''}>»</button>`;
    pagHtml += `</div>`;

    document.getElementById('paginationBox').innerHTML = pagHtml;
}

function goToPage(page) {
    currentPage = page;
    renderTable();
}

// KHỞI TẠO CHƯƠNG TRÌNH
initCharts();
updateData();
setInterval(() => updateData(false), 3000);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>