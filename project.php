<?php
// 1. Panggil Satpam & Koneksi Global
include 'layouts/auth_and_config.php';

// 2. LOGIC DATA GANTT CHART
$qChart = mysqli_query($conn, "SELECT * FROM tb_projects ORDER BY due_date ASC");
$ganttData = [];
while ($r = mysqli_fetch_assoc($qChart)) {
    $start = !empty($r['created_at']) ? strtotime($r['created_at']) : strtotime($r['due_date'] . ' -7 days');
    $end   = strtotime($r['due_date']);
    if ($start > $end) $start = $end - (86400 * 3);
    $color = ($r['status'] == 'Done') ? '#10b981' : (($r['status'] == 'In Progress') ? '#3b82f6' : '#94a3b8');
    if ($r['status'] != 'Done' && time() > $end) $color = '#ef4444';

    $ganttData[] = [
        'x' => $r['project_name'],
        'y' => [$start * 1000, $end * 1000],
        'fillColor' => $color,
        'meta' => $r['status'] . ' (' . $r['activity'] . ')'
    ];
}
$jsonGantt = json_encode($ganttData);

// 3. PRELOAD DATA WBS TASKS (UNTUK SLIDE-OVER DRAWER YANG CEPAT & TANPA RELOAD)
$allTasks = [];
$qAllTasks = mysqli_query($conn, "SELECT * FROM tb_project_tasks ORDER BY task_id ASC");
while ($t = mysqli_fetch_assoc($qAllTasks)) {
    $pId = $t['project_id'];
    if (!isset($allTasks[$pId])) {
        $allTasks[$pId] = [];
    }
    $allTasks[$pId][] = $t;
}
$jsonTasks = json_encode($allTasks);

// 4. KONFIGURASI LAYOUT
$pageTitle = "Project Timeline";

$extraMenu = '';
if ($role_user == 'admin' || $role_user == 'section') {
    $extraMenu = '
        <button onclick="openModal(\'modalProject\')" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-1.5 rounded-full text-sm font-medium transition shadow-lg shadow-indigo-600/20 flex items-center gap-2">
            <i class="fas fa-plus"></i> <span class="hidden sm:inline">New Project</span>
        </button>';
}

$extraHead = '
    <script src="assets/vendor/apexcharts.js"></script>
    <link href="assets/vendor/tom-select.css" rel="stylesheet">
    <script src="assets/vendor/tom-select.complete.min.js"></script>
    <style>
        .ts-control { background-color: #0f172a !important; border: 1px solid #334155 !important; color: #fff !important; border-radius: 0.5rem; }
        .ts-dropdown { background-color: #1e293b !important; border: 1px solid #334155 !important; color: #fff !important; }
        .project-menu { transform-origin: top right; transition: all 0.1s ease-out; }
        input[type="date"] { color-scheme: dark; }
        
        /* Animasi Slide-Over Drawer */
        #kpiDrawerPanel { transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1); }
        #kpiDrawerBackdrop { transition: opacity 0.3s ease; }
    </style>
';
?>

<head>
    <meta name="turbo-cache-control" content="no-preview">
</head>

<!DOCTYPE html>
<html lang="id">

    <?php include 'layouts/head.php'; ?>

<body class="bg-slate-900 text-slate-200 font-sans antialiased">

    <div class="flex h-screen overflow-hidden">

    <?php include 'layouts/sidebar.php'; ?>

        <!-- <main class="flex-1 flex flex-col overflow-y-auto relative pb-24" id="main-content"> -->
        <main class="flex-1 flex flex-col overflow-hidden relative" id="main-content">

        <?php include 'layouts/header.php'; ?>

            <!-- <div class="p-6 md:p-8 fade-in h-full overflow-x-auto"> -->
            <div class="flex-1 min-h-0 p-6 md:p-8 pb-4 fade-in overflow-x-auto">
                <div class="flex flex-col md:flex-row gap-6 h-full">

                    <!-- ==================== KOLOM 1: TO DO ==================== -->
                    <?php
                    $sqlCount1 = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_projects WHERE status='To Do'");
                    $count1 = mysqli_fetch_assoc($sqlCount1)['total'];
                    ?>
                    <div class="flex-1 min-w-[320px] flex flex-col bg-slate-800/40 rounded-xl border border-slate-700/60">
                        <div class="p-4 border-b border-slate-700/60 flex justify-between items-center sticky top-0 bg-slate-800/95 backdrop-blur rounded-t-xl z-10">
                            <h3 class="font-bold text-slate-300 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span> To Do
                            </h3>
                            <span class="bg-slate-700/80 text-slate-300 text-xs font-semibold px-2.5 py-0.5 rounded-full"><?php echo $count1; ?></span>
                        </div>

                        <div class="p-4 space-y-3.5 overflow-y-auto custom-scroll flex-1 min-h-0">
                            <?php
                            $query = mysqli_query($conn, "SELECT * FROM tb_projects WHERE status='To Do' ORDER BY due_date ASC");
                            while ($row = mysqli_fetch_assoc($query)) {
                                $pId = $row['project_id'];
                                $clean_name = htmlspecialchars(str_replace("'", "\'", str_replace(array("\r", "\n"), "_ENTER_", $row['project_name'])), ENT_QUOTES);
                                $clean_desc = htmlspecialchars(str_replace("'", "\'", str_replace(array("\r", "\n"), "_ENTER_", $row['description'])), ENT_QUOTES);
                                $clean_act  = htmlspecialchars(str_replace("'", "\'", str_replace(array("\r", "\n"), "_ENTER_", $row['activity'])), ENT_QUOTES);
                                $jmlTask = isset($allTasks[$pId]) ? count(array_filter($allTasks[$pId], fn($t) => $t['parent_id'] === null)) : 0;
                            ?>
                                <div onclick="openKpiDrawer(<?php echo $pId; ?>, '<?php echo htmlspecialchars($row['project_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['plant'], ENT_QUOTES); ?>', '<?php echo $row['status']; ?>')"
                                     class="bg-slate-800/90 p-4 rounded-xl border border-slate-700/80 shadow-sm hover:border-indigo-500/80 hover:bg-slate-800 transition cursor-pointer group">
                                    
                                    <div class="flex justify-between items-start mb-2.5">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[11px] font-bold text-indigo-400 bg-indigo-500/10 px-2 py-0.5 rounded"><?php echo $row['category_badge']; ?></span>
                                            <?php if(!empty($row['plant'])): ?>
                                                <span class="text-[10px] font-semibold text-slate-400 bg-slate-700/50 px-2 py-0.5 rounded"><?php echo $row['plant']; ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="relative">
                                            <button onclick="event.stopPropagation(); toggleProjectMenu('menu-<?php echo $pId; ?>')" class="text-slate-500 hover:text-white p-1 rounded transition hover:bg-slate-700/50">
                                                <i class="fas fa-ellipsis-h"></i>
                                            </button>

                                            <div id="menu-<?php echo $pId; ?>" class="project-menu hidden absolute right-0 top-6 w-32 bg-slate-900 border border-slate-700 rounded-lg shadow-xl z-20 overflow-hidden">
                                                <?php if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'section'): ?>
                                                    <button onclick="event.stopPropagation(); editProject(
                                                        '<?php echo $pId; ?>', '<?php echo $clean_name; ?>', '<?php echo $clean_desc; ?>',
                                                        '<?php echo $row['due_date']; ?>', '<?php echo htmlspecialchars($row['category_badge'], ENT_QUOTES); ?>',
                                                        '<?php echo htmlspecialchars($row['team_members'], ENT_QUOTES); ?>', '<?php echo $clean_act; ?>',
                                                        '<?php echo htmlspecialchars($row['plant'], ENT_QUOTES); ?>', '<?php echo $row['status']; ?>'
                                                    )" class="w-full text-left px-4 py-2 text-xs text-slate-300 hover:bg-blue-600 hover:text-white transition flex items-center gap-2">
                                                        <i class="fas fa-pen"></i> Edit
                                                    </button>
                                                    <button onclick="event.stopPropagation(); confirmDeleteProject(<?php echo $pId; ?>)" class="w-full text-left px-4 py-2 text-xs text-slate-300 hover:bg-red-600 hover:text-white transition flex items-center gap-2 border-t border-slate-700/50">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <h4 class="text-white font-semibold mb-1 group-hover:text-indigo-400 transition"><?php echo $row['project_name']; ?></h4>
                                    <p class="text-xs text-slate-400 mb-3 line-clamp-2"><?php echo $row['description']; ?></p>

                                    <div class="flex justify-between items-center pt-2.5 border-t border-slate-700/50">
                                        <div class="flex -space-x-2">
                                            <?php
                                            $members = explode(',', $row['team_members']);
                                            $colors = ['bg-blue-500', 'bg-emerald-500', 'bg-purple-500', 'bg-amber-500'];
                                            foreach ($members as $index => $member) {
                                                if ($index > 2 || empty(trim($member))) continue;
                                                $initial = substr(trim($member), 0, 1);
                                                $bg = $colors[$index % 4];
                                                echo "<div class='w-6 h-6 rounded-full $bg flex items-center justify-center text-[10px] font-bold text-white ring-2 ring-slate-800' title='$member'>$initial</div>";
                                            }
                                            ?>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <span class="text-[11px] text-indigo-400 font-medium group-hover:underline">
                                                <i class="fas fa-sitemap mr-1"></i><?php echo $jmlTask; ?> WBS
                                            </span>
                                            <span class="text-xs text-slate-500">
                                                <i class="far fa-clock mr-1"></i><?php echo date('d M', strtotime($row['due_date'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <!-- ==================== KOLOM 2: IN PROGRESS (RINGKAS & BERSIH) ==================== -->
                    <?php
                    $sqlCount2 = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_projects WHERE status='In Progress'");
                    $count2 = mysqli_fetch_assoc($sqlCount2)['total'];
                    ?>
                    <div class="flex-1 min-w-[340px] flex flex-col bg-slate-800/40 rounded-xl border border-slate-700/60">
                        <div class="p-4 border-b border-slate-700/60 flex justify-between items-center sticky top-0 bg-slate-800/95 backdrop-blur rounded-t-xl z-10">
                            <h3 class="font-bold text-blue-400 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-500 animate-pulse"></span> In Progress
                            </h3>
                            <span class="bg-blue-500/20 text-blue-300 text-xs font-semibold px-2.5 py-0.5 rounded-full"><?php echo $count2; ?></span>
                        </div>

                        <div class="p-4 space-y-3.5 overflow-y-auto custom-scroll flex-1 min-h-0">
                            <?php
                            $query = mysqli_query($conn, "SELECT * FROM tb_projects WHERE status='In Progress' ORDER BY due_date ASC");
                            while ($row = mysqli_fetch_assoc($query)) {
                                $safe_desc = str_replace(array("\r\n", "\r", "\n"), "_ENTER_", $row['description']);
                                $pct = $row['progress_percent'];
                                $pId = $row['project_id'];
                                
                                $barColor = 'bg-blue-500';
                                if ($pct > 75) $barColor = 'bg-emerald-500';
                                elseif ($pct < 25) $barColor = 'bg-red-500';

                                $jmlTask = isset($allTasks[$pId]) ? count(array_filter($allTasks[$pId], fn($t) => $t['parent_id'] === null)) : 0;
                            ?>
                                <div onclick="openKpiDrawer(<?php echo $pId; ?>, '<?php echo htmlspecialchars($row['project_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['plant'], ENT_QUOTES); ?>', '<?php echo $row['status']; ?>')"
                                     class="bg-slate-800/90 p-4 rounded-xl border border-slate-700/80 shadow-sm hover:border-cyan-500/80 hover:bg-slate-800 transition cursor-pointer group">
                                    
                                    <div class="flex justify-between items-start mb-2.5">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[11px] font-bold text-blue-400 bg-blue-500/10 px-2 py-0.5 rounded"><?php echo $row['category_badge']; ?></span>
                                            <?php if(!empty($row['plant'])): ?>
                                                <span class="text-[10px] font-semibold text-slate-400 bg-slate-700/50 px-2 py-0.5 rounded"><?php echo $row['plant']; ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="relative">
                                            <button onclick="event.stopPropagation(); toggleProjectMenu('menu-<?php echo $pId; ?>')" class="text-slate-500 hover:text-white p-1 rounded transition hover:bg-slate-700/50">
                                                <i class="fas fa-ellipsis-h"></i>
                                            </button>

                                            <div id="menu-<?php echo $pId; ?>" class="project-menu hidden absolute right-0 top-6 w-32 bg-slate-900 border border-slate-700 rounded-lg shadow-xl z-20 overflow-hidden">
                                                <?php if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'section'): ?>
                                                    <button onclick="event.stopPropagation(); editProject(
                                                        '<?php echo $pId; ?>', '<?php echo htmlspecialchars($row['project_name'], ENT_QUOTES); ?>',
                                                        '<?php echo htmlspecialchars($safe_desc, ENT_QUOTES); ?>', '<?php echo $row['due_date']; ?>',
                                                        '<?php echo htmlspecialchars($row['category_badge'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['team_members'], ENT_QUOTES); ?>',
                                                        '<?php echo htmlspecialchars($row['activity'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['plant'], ENT_QUOTES); ?>',
                                                        '<?php echo $row['status']; ?>'
                                                    )" class="w-full text-left px-4 py-2 text-xs text-slate-300 hover:bg-blue-600 hover:text-white transition flex items-center gap-2">
                                                        <i class="fas fa-pen"></i> Edit
                                                    </button>
                                                    <button onclick="event.stopPropagation(); confirmDeleteProject(<?php echo $pId; ?>)" class="w-full text-left px-4 py-2 text-xs text-slate-300 hover:bg-red-600 hover:text-white transition flex items-center gap-2 border-t border-slate-700/50">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <h4 class="text-white font-semibold mb-1 group-hover:text-cyan-400 transition"><?php echo $row['project_name']; ?></h4>
                                    <p class="text-xs text-slate-400 mb-3 line-clamp-2"><?php echo $row['description']; ?></p>

                                    <!-- OVERALL KPI PROGRESS BAR -->
                                    <div class="mb-3">
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="text-[10px] text-slate-400 font-semibold tracking-wider">KPI PROGRESS</span>
                                            <span id="card-pct-<?php echo $pId; ?>" class="text-xs font-bold text-cyan-400"><?php echo $pct; ?>%</span>
                                        </div>
                                        <div class="w-full bg-slate-950 rounded-full h-2 overflow-hidden border border-slate-700/60 p-0.5">
                                            <div id="card-bar-<?php echo $pId; ?>" class="<?php echo $barColor; ?> h-full rounded-full transition-all duration-300" style="width: <?php echo $pct; ?>%;"></div>
                                        </div>
                                    </div>

                                    <!-- FOOTER CARD -->
                                    <div class="flex justify-between items-center pt-2.5 border-t border-slate-700/50">
                                        <div class="flex -space-x-2">
                                            <?php
                                            $members = explode(',', $row['team_members']);
                                            $colors = ['bg-blue-500', 'bg-emerald-500', 'bg-purple-500', 'bg-amber-500'];
                                            foreach ($members as $index => $member) {
                                                if ($index > 2 || empty(trim($member))) continue;
                                                $initial = substr(trim($member), 0, 1);
                                                $bg = $colors[$index % 4];
                                                echo "<div class='w-6 h-6 rounded-full $bg flex items-center justify-center text-[10px] font-bold text-white ring-2 ring-slate-800' title='$member'>$initial</div>";
                                            }
                                            ?>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <span class="text-[11px] bg-cyan-500/10 text-cyan-400 border border-cyan-500/20 px-2 py-0.5 rounded-md font-medium group-hover:bg-cyan-500 group-hover:text-slate-950 transition">
                                                <i class="fas fa-sitemap mr-1"></i><span id="card-taskcount-<?php echo $pId; ?>"><?php echo $jmlTask; ?></span> Task
                                            </span>
                                            <span class="text-xs text-slate-500">
                                                <i class="far fa-clock mr-1"></i><?php echo date('d M', strtotime($row['due_date'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <!-- ==================== KOLOM 3: DONE ==================== -->
                    <?php
                    $sqlCount3 = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_projects WHERE status='Done'");
                    $count3 = mysqli_fetch_assoc($sqlCount3)['total'];
                    ?>
                    <div class="flex-1 min-w-[300px] flex flex-col bg-slate-800/40 rounded-xl border border-slate-700/60">
                        <div class="p-4 border-b border-slate-700/60 flex justify-between items-center sticky top-0 bg-slate-800/95 backdrop-blur rounded-t-xl z-10">
                            <h3 class="font-bold text-emerald-400 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Done
                            </h3>
                            <span class="bg-emerald-500/20 text-emerald-300 text-xs font-semibold px-2.5 py-0.5 rounded-full"><?php echo $count3; ?></span>
                        </div>

                        <div class="p-4 space-y-3.5 overflow-y-auto custom-scroll flex-1 min-h-0">
                            <?php
                            $query = mysqli_query($conn, "SELECT * FROM tb_projects WHERE status='Done' ORDER BY due_date DESC LIMIT 12");
                            while ($row = mysqli_fetch_assoc($query)) {
                                $pId = $row['project_id'];
                            ?>
                                <div onclick="openKpiDrawer(<?php echo $pId; ?>, '<?php echo htmlspecialchars($row['project_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['plant'], ENT_QUOTES); ?>', '<?php echo $row['status']; ?>')"
                                     class="bg-slate-800/70 p-4 rounded-xl border border-slate-700/60 shadow-sm opacity-80 hover:opacity-100 hover:border-emerald-500/60 transition cursor-pointer group">
                                    
                                    <div class="flex justify-between items-start mb-2">
                                        <span class="text-[11px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded"><?php echo $row['category_badge']; ?></span>
                                        <div class="relative">
                                            <button onclick="event.stopPropagation(); toggleProjectMenu('menu-<?php echo $pId; ?>')" class="text-emerald-500 hover:text-emerald-400 p-1 rounded transition hover:bg-slate-700/50">
                                                <i class="fas fa-check-circle"></i>
                                            </button>

                                            <div id="menu-<?php echo $pId; ?>" class="project-menu hidden absolute right-0 top-6 w-32 bg-slate-900 border border-slate-700 rounded-lg shadow-xl z-20 overflow-hidden">
                                                <?php if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'section'): ?>
                                                    <button onclick="event.stopPropagation(); editProject(
                                                        '<?php echo $pId; ?>', '<?php echo htmlspecialchars($row['project_name'], ENT_QUOTES); ?>',
                                                        '<?php echo htmlspecialchars($row['description'], ENT_QUOTES); ?>', '<?php echo $row['due_date']; ?>',
                                                        '<?php echo htmlspecialchars($row['category_badge'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['team_members'], ENT_QUOTES); ?>',
                                                        '<?php echo htmlspecialchars($row['activity'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['plant'], ENT_QUOTES); ?>',
                                                        '<?php echo $row['status']; ?>'
                                                    )" class="w-full text-left px-4 py-2 text-xs text-slate-300 hover:bg-blue-600 hover:text-white transition flex items-center gap-2">
                                                        <i class="fas fa-pen"></i> Edit
                                                    </button>
                                                    <button onclick="event.stopPropagation(); confirmDeleteProject(<?php echo $pId; ?>)" class="w-full text-left px-4 py-2 text-xs text-slate-300 hover:bg-red-600 hover:text-white transition flex items-center gap-2 border-t border-slate-700/50">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <h4 class="text-slate-300 font-medium mb-1 line-through group-hover:no-underline transition"><?php echo $row['project_name']; ?></h4>
                                    <p class="text-xs text-slate-500 mb-3 line-clamp-1"><?php echo $row['description']; ?></p>
                                    <div class="flex justify-between items-center border-t border-slate-700/50 pt-2">
                                        <span class="text-xs text-slate-500">Selesai: <?php echo date('d M Y', strtotime($row['due_date'])); ?></span>
                                        <span class="text-[11px] text-emerald-400/80"><i class="fas fa-eye mr-1"></i>Lihat WBS</span>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- =========================================================================
         SLIDE-OVER DETAIL DRAWER (PANEL KANAN UNTUK KELOLA WBS KPI SECARA LEGA)
         ========================================================================= -->
    <div id="kpiDrawerWrapper" class="fixed inset-0 z-50 hidden">
        <!-- Backdrop -->
        <div id="kpiDrawerBackdrop" onclick="closeKpiDrawer()" class="absolute inset-0 bg-black/60 backdrop-blur-xs opacity-0"></div>

        <!-- Drawer Panel -->
        <div id="kpiDrawerPanel" class="absolute right-0 top-0 bottom-0 w-full max-w-2xl bg-slate-900 border-l border-slate-700/80 shadow-2xl flex flex-col translate-x-full">
            
            <!-- Drawer Header -->
            <div class="p-6 border-b border-slate-800 bg-slate-900/95 flex justify-between items-start gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1.5">
                        <span id="drawerPlantBadge" class="text-[11px] font-bold uppercase tracking-wider bg-indigo-500/20 text-indigo-300 px-2.5 py-0.5 rounded">PLANT</span>
                        <span id="drawerStatusBadge" class="text-[11px] font-bold uppercase tracking-wider bg-blue-500/20 text-blue-300 px-2.5 py-0.5 rounded">IN PROGRESS</span>
                    </div>
                    <h2 id="drawerProjectTitle" class="text-xl font-bold text-white leading-snug">Nama Project</h2>
                </div>
                <button onclick="closeKpiDrawer()" class="p-2 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- Overall Progress Summary Banner -->
            <div class="px-6 py-4 bg-slate-950/60 border-b border-slate-800/80">
                <div class="flex justify-between items-end mb-2">
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Overall KPI Completion</span>
                        <p class="text-[11px] text-slate-500">Dihitung otomatis dari rata-rata seluruh Main Task & Sub-Task</p>
                    </div>
                    <span id="drawerOverallPct" class="text-2xl font-extrabold text-cyan-400 font-mono">0%</span>
                </div>
                <div class="w-full bg-slate-900 rounded-full h-3 overflow-hidden border border-slate-700/80 p-0.5">
                    <div id="drawerOverallBar" class="bg-cyan-500 h-full rounded-full transition-all duration-300" style="width: 0%;"></div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="px-6 py-3 bg-slate-900 border-b border-slate-800 flex justify-between items-center">
                <span class="text-xs font-semibold text-slate-300 flex items-center gap-2">
                    <i class="fas fa-sitemap text-cyan-400"></i> Work Breakdown Structure (WBS)
                </span>
                <?php if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'section'): ?>
                    <button type="button" id="btnDrawerAddMainTask" class="bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-medium px-3 py-1.5 rounded-lg transition shadow flex items-center gap-1.5">
                        <i class="fas fa-plus"></i> Tambah Main Task
                    </button>
                <?php endif; ?>
            </div>

            <!-- Drawer Body (Tree List) -->
            <div id="drawerTreeContainer" class="flex-1 overflow-y-auto p-6 space-y-4 custom-scroll">
                <!-- Di-render dinamis lewat JavaScript -->
            </div>

        </div>
    </div>

    <!-- MODAL CREATE PROJECT -->
    <div id="modalProject" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm transition-opacity" onclick="closeModal('modalProject')"></div>
        <div class="relative flex items-center justify-center min-h-screen p-4">
            <div class="bg-slate-900 border border-slate-700 w-full max-w-lg rounded-xl shadow-2xl p-6 relative">
                <div class="flex justify-between items-center mb-6 border-b border-slate-800 pb-4">
                    <h3 class="text-xl font-bold text-white flex items-center gap-2">
                        <i class="fas fa-rocket text-indigo-400"></i> New Project On Going
                    </h3>
                    <button onclick="closeModal('modalProject')" class="text-slate-400 hover:text-red-400"><i class="fas fa-times text-xl"></i></button>
                </div>

                <form action="process/process_add_project.php" method="POST" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Plant</label>
                            <select name="plant" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                <option value="">-- Pilih --</option>
                                <option value="PLANT A">PLANT A</option>
                                <option value="PLANT BCHIT">PLANT BCHIT</option>
                                <option value="PLANT D/K">PLANT D/K</option>
                                <option value="PLANT E">PLANT E</option>
                                <option value="PLANT TBR">PLANT TBR</option>
                                <option value="PLANT MIXING">PLANT MIXING</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Activity</label>
                            <select name="activity" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                <option value="">-- Pilih --</option>
                                <option value="Not Start">Not Start</option>
                                <option value="Meeting & Discussion">Meeting & Discussion</option>
                                <option value="Prepare BQ">Prepare BQ</option>
                                <option value="Fabrication">Fabrication</option>
                                <option value="Installation">Installation</option>
                                <option value="Commissioning">Commissioning</option>
                                <option value="Done">Done</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Project Name</label>
                        <input type="text" name="project_name" placeholder="Nama Project..." class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" required>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Description</label>
                        <textarea name="description" rows="2" placeholder="Detail..." class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Deadline</label>
                            <input type="date" name="due_date" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Project Status</label>
                            <select name="status" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" required>
                                <option value="">-- Pilih --</option>
                                <option value="In Progress">In Progress</option>
                                <option value="To Do">To Do</option>
                                <option value="Done">Done</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Lead Engineer (Team)</label>
                        <select name="team[]" id="create_team" multiple placeholder="Pilih Tim..." autocomplete="off" class="w-full">
                            <option value="">-- Pilih --</option>
                            <?php if (isset($teamList)) {
                                foreach ($teamList as $member): ?>
                                    <option value="<?php echo $member; ?>"><?php echo $member; ?></option>
                            <?php endforeach;
                            } ?>
                        </select>
                    </div>

                    <input type="hidden" name="category" value="Upgrade">

                    <div class="pt-4 flex gap-3 border-t border-slate-800 mt-2">
                        <button type="button" onclick="closeModal('modalProject')" class="flex-1 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg text-sm">Batal</button>
                        <button type="submit" class="flex-1 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg transition text-sm font-medium shadow-lg shadow-indigo-600/20">
                            Create Project
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT PROJECT -->
    <div id="modalEditProject" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm transition-opacity" onclick="closeModal('modalEditProject')"></div>
        <div class="relative flex items-center justify-center min-h-screen p-4">
            <div class="bg-slate-900 border border-slate-700 w-full max-w-lg rounded-xl shadow-2xl p-6 relative">
                <div class="flex justify-between items-center mb-6 border-b border-slate-800 pb-4">
                    <h3 class="text-xl font-bold text-white flex items-center gap-2"><i class="fas fa-edit text-blue-400"></i> Edit Project</h3>
                    <button onclick="closeModal('modalEditProject')" class="text-slate-400 hover:text-red-400"><i class="fas fa-times text-xl"></i></button>
                </div>

                <form action="process/process_edit_project.php" method="POST" class="space-y-4">
                    <input type="hidden" name="redirect_to" value="project.php">
                    <input type="hidden" name="project_id" id="edit_id">

                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-xs text-slate-400 mb-1">Plant</label>
                            <select name="plant" id="edit_plant" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                <option value="PLANT A">PLANT A</option>
                                <option value="PLANT BCHIT">PLANT BCHIT</option>
                                <option value="PLANT D/K">PLANT D/K</option>
                                <option value="PLANT E">PLANT E</option>
                                <option value="PLANT TBR">PLANT TBR</option>
                                <option value="PLANT MIXING">PLANT MIXING</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Project Status</label>
                            <select name="status" id="edit_status" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                <option value="To Do">To Do</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Done">Done</option>
                            </select>
                        </div>
                    </div>

                    <div><label class="block text-xs text-slate-400 mb-1">Project Name</label><input type="text" name="project_name" id="edit_name" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs text-slate-400 mb-1">Description</label><textarea name="description" id="edit_desc" rows="2" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm"></textarea></div>

                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-xs text-slate-400 mb-1">Activity (Status)</label>
                            <select name="activity" id="edit_act" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                <option value="Not Start">Not Start</option>
                                <option value="Meeting & Discussion">Meeting & Discussion</option>
                                <option value="Prepare BQ">Prepare BQ</option>
                                <option value="Fabrication">Fabrication</option>
                                <option value="Installation">Installation</option>
                                <option value="Commissioning">Commissioning</option>
                                <option value="Done">Done</option>
                            </select>
                        </div>
                        <div><label class="block text-xs text-slate-400 mb-1">Deadline</label><input type="date" name="due_date" id="edit_date" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm"></div>
                    </div>

                    <div><label class="block text-xs text-slate-400 mb-1">Team Members</label>
                        <select name="team[]" id="edit_team" multiple placeholder="Pilih Tim..." autocomplete="off" class="w-full bg-slate-950 border border-slate-700 text-white rounded px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                            <option value="">-- Pilih Lead Engineer --</option>
                            <?php if (isset($teamList)) {
                                foreach ($teamList as $member): ?>
                                    <option value="<?php echo $member; ?>"><?php echo $member; ?></option>
                            <?php endforeach;
                            } ?>
                        </select>
                    </div>

                    <div class="pt-4 flex gap-3 border-t border-slate-800">
                        <button type="button" onclick="closeModal('modalEditProject')" class="flex-1 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg text-sm">Batal</button>
                        <button type="submit" class="flex-1 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-sm font-medium shadow-lg">Update Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include 'layouts/mobile_nav.php'; ?>
    <?php include 'layouts/scripts.php'; ?>

    <script src="assets/js/ui-sidebar.js"></script>
    <script src="assets/js/ui-modal.js"></script>

    <script>
        var tomSelectCreate, tomSelectEdit;
        const canEditWbs = <?php echo ($role_user == 'admin' || $role_user == 'section') ? 'true' : 'false'; ?>;
        let projectTasksStore = <?php echo $jsonTasks ?: '{}'; ?>;
        let activeDrawerProjectId = null;

        (function() {
            if (document.documentElement.hasAttribute("data-turbo-preview")) return;
            if (!window.location.pathname.includes('project.php')) return;

            if (document.getElementById('create_team')) {
                tomSelectCreate = new TomSelect("#create_team", { plugins: ['remove_button'], create: false, maxItems: 5 });
            }
            if (document.getElementById('edit_team')) {
                tomSelectEdit = new TomSelect("#edit_team", { plugins: ['remove_button'], create: false, maxItems: 5 });
            }
        })();

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.fa-ellipsis-h') && !e.target.closest('button[onclick*="toggleProjectMenu"]')) {
                document.querySelectorAll('.project-menu').forEach(el => el.classList.add('hidden'));
            }
        });

        function toggleProjectMenu(menuId) {
            document.querySelectorAll('.project-menu').forEach(el => {
                if (el.id !== menuId) el.classList.add('hidden');
            });
            const menu = document.getElementById(menuId);
            if (menu) menu.classList.toggle('hidden');
        }

        function editProject(id, name, desc, date, cat, team, act, plant, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name.split("_ENTER_").join("\n");
            document.getElementById('edit_desc').value = desc.split("_ENTER_").join("\n");
            document.getElementById('edit_date').value = date;
            document.getElementById('edit_act').value = act.split("_ENTER_").join(" ");
            document.getElementById('edit_plant').value = plant;
            if (document.getElementById('edit_status')) document.getElementById('edit_status').value = status;

            if (tomSelectEdit) {
                tomSelectEdit.clear();
                if (team) {
                    team.split(',').map(item => item.trim()).forEach(m => tomSelectEdit.addItem(m));
                }
            }
            openModal('modalEditProject');
        }

        function confirmDeleteProject(id) {
            document.querySelectorAll('.project-menu').forEach(el => el.classList.add('hidden'));
            Swal.fire({
                title: 'Hapus Project?', text: "Data tidak bisa dikembalikan!", icon: 'warning',
                showCancelButton: true, background: '#1e293b', color: '#fff',
                confirmButtonColor: '#ef4444', confirmButtonText: 'Ya, Hapus!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'delete/delete_project.php?id=' + id + '&redirect=project.php';
                }
            });
        }

        // =========================================================================
        // SLIDE-OVER DRAWER WBS LOGIC
        // =========================================================================
        function openKpiDrawer(projectId, projectName, plant, status) {
            activeDrawerProjectId = projectId;

            document.getElementById('drawerProjectTitle').innerText = projectName;
            document.getElementById('drawerPlantBadge').innerText = plant || 'GENERAL';
            document.getElementById('drawerStatusBadge').innerText = status;

            const btnAddMain = document.getElementById('btnDrawerAddMainTask');
            if (btnAddMain) {
                btnAddMain.onclick = () => promptAddTask(projectId, null, 'Main Task (Level 2)');
            }

            renderDrawerWbsTree(projectId);

            // Animasi buka drawer
            const wrapper = document.getElementById('kpiDrawerWrapper');
            const backdrop = document.getElementById('kpiDrawerBackdrop');
            const panel = document.getElementById('kpiDrawerPanel');

            wrapper.classList.remove('hidden');
            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                panel.classList.remove('translate-x-full');
            });
        }

        function closeKpiDrawer() {
            const wrapper = document.getElementById('kpiDrawerWrapper');
            const backdrop = document.getElementById('kpiDrawerBackdrop');
            const panel = document.getElementById('kpiDrawerPanel');

            backdrop.classList.add('opacity-0');
            panel.classList.add('translate-x-full');

            setTimeout(() => {
                wrapper.classList.add('hidden');
                activeDrawerProjectId = null;
            }, 300);
        }

        function renderDrawerWbsTree(projectId) {
            const container = document.getElementById('drawerTreeContainer');
            const tasks = projectTasksStore[projectId] || [];
            const mainTasks = tasks.filter(t => t.parent_id === null || t.parent_id === "");

            // Hitung persentase overall
            let overallPct = 0;
            if (mainTasks.length > 0) {
                const sum = mainTasks.reduce((acc, t) => acc + parseInt(t.progress_percent || 0), 0);
                overallPct = Math.round(sum / mainTasks.length);
            } else {
                const cardPctEl = document.getElementById('card-pct-' + projectId);
                if (cardPctEl) overallPct = parseInt(cardPctEl.innerText) || 0;
            }

            updateDrawerSummaryUI(projectId, overallPct, mainTasks.length);

            if (mainTasks.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-12 border-2 border-dashed border-slate-800 rounded-xl">
                        <i class="fas fa-layer-group text-3xl text-slate-600 mb-3"></i>
                        <p class="text-sm text-slate-400 font-medium">Belum ada rincian Work Breakdown Structure (WBS)</p>
                        <p class="text-xs text-slate-500 mt-1">Klik tombol <b>+ Tambah Main Task</b> di atas untuk mulai memecah KPI.</p>
                    </div>
                `;
                return;
            }

            let html = '';
            mainTasks.forEach((mTask, idx) => {
                const mId = mTask.task_id;
                const subTasks = tasks.filter(t => String(t.parent_id) === String(mId));
                const mPct = parseInt(mTask.progress_percent || 0);
                // const badgeColor = mPct === 100 ? 'text-emerald-400 bg-emerald-500/10' : 'text-cyan-400 bg-cyan-500/10';
                const badgeColor = getSubPctBadgeClass(mPct);

                html += `
                    <div class="bg-slate-800/70 border border-slate-700/80 rounded-xl p-4 shadow-sm">
                        <div class="flex justify-between items-center gap-3 pb-3 border-b border-slate-700/60">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-md bg-indigo-500/20 text-indigo-300 text-xs font-bold flex items-center justify-center">${idx + 1}</span>
                                <h4 class="font-semibold text-white text-sm">${escapeHtml(mTask.task_name)}</h4>
                            </div>

                            <div class="flex items-center gap-2.5 shrink-0">
                                <span id="drawer-mtask-pct-${mId}" class="text-xs font-bold font-mono px-2.5 py-0.5 rounded border ${badgeColor}">${mPct}%</span>
                                ${canEditWbs ? `
                                    <button type="button" onclick="promptAddTask(${projectId}, ${mId}, 'Sub-Task untuk ${escapeHtml(mTask.task_name).replace(/'/g, "\\'")}')" title="Tambah Sub-Task" class="text-xs bg-slate-700 hover:bg-emerald-600 text-slate-200 hover:text-white px-2 py-1 rounded transition">
                                        <i class="fas fa-plus"></i> Sub
                                    </button>
                                    <button type="button" onclick="deleteTaskItem(${mId})" title="Hapus Main Task" class="text-xs text-slate-500 hover:text-red-400 p-1 transition">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                ` : ''}
                            </div>
                        </div>

                        <div class="mt-3 space-y-2.5 pl-2">
                `;

                if (subTasks.length === 0) {
                    html += `<p class="text-xs text-slate-500 italic py-1">Belum ada sub-pekerjaan. Klik <b>+ Sub</b> untuk menambahkan detail.</p>`;
                } else {
                    subTasks.forEach((sTask, sIdx) => {
                        const sId = sTask.task_id;
                        const sPct = parseInt(sTask.progress_percent || 0);
                        const letter = String.fromCharCode(97 + sIdx);
                        const sBadgeClass = getSubPctBadgeClass(sPct);

                        html += `
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-900/70 p-2.5 rounded-lg border border-slate-800/90 hover:border-slate-700 transition">
                                <div class="flex items-center gap-2 text-xs text-slate-300 flex-1 min-w-0">
                                    <span class="text-slate-500 font-mono font-semibold">${letter}.</span>
                                    <span class="truncate" title="${escapeHtml(sTask.task_name)}">${escapeHtml(sTask.task_name)}</span>
                                </div>

                                <div class="flex items-center gap-3 shrink-0 justify-end">
                                    ${canEditWbs ? `
                                        <input type="range" min="0" max="100" value="${sPct}"
                                            class="w-28 h-1.5 bg-slate-700 rounded-lg appearance-none cursor-pointer accent-cyan-400"
                                            oninput="
                                                const el = document.getElementById('drawer-stask-pct-${sId}');
                                                el.innerText = this.value + '%';
                                                el.className = 'text-[11px] font-mono font-bold px-2 py-0.5 rounded border w-12 text-center transition-colors ' + getSubPctBadgeClass(this.value);
                                            "
                                            onchange="updateSubTaskProgress(this.value, ${sId}, ${mId}, ${projectId})">
                                    ` : ''}
                                    <span id="drawer-stask-pct-${sId}" class="text-[11px] font-mono font-bold px-2 py-0.5 rounded border w-12 text-center transition-colors ${sBadgeClass}">${sPct}%</span>
                                    ${canEditWbs ? `
                                        <button type="button" onclick="deleteTaskItem(${sId})" class="text-slate-600 hover:text-red-400 text-xs px-1 transition" title="Hapus Sub-Task">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                    });
                }

                html += `</div></div>`;
            });

            container.innerHTML = html;
        }

        function updateDrawerSummaryUI(projectId, overallPct, taskCount) {
            const barColor = overallPct > 75 ? 'bg-emerald-500' : (overallPct < 25 ? 'bg-red-500' : 'bg-cyan-500');

            // Update di Drawer
            const dPct = document.getElementById('drawerOverallPct');
            const dBar = document.getElementById('drawerOverallBar');
            if (dPct) dPct.innerText = overallPct + '%';
            if (dBar) {
                dBar.style.width = overallPct + '%';
                dBar.className = `${barColor} h-full rounded-full transition-all duration-300`;
            }

            // Sinkronisasi langsung ke Kartu Kanban di belakangnya
            const cPct = document.getElementById('card-pct-' + projectId);
            const cBar = document.getElementById('card-bar-' + projectId);
            const cCount = document.getElementById('card-taskcount-' + projectId);

            if (cPct) cPct.innerText = overallPct + '%';
            if (cBar) {
                cBar.style.width = overallPct + '%';
                cBar.className = `${barColor} h-full rounded-full transition-all duration-300`;
            }
            if (cCount && taskCount !== undefined) cCount.innerText = taskCount;
        }

        function updateSubTaskProgress(val, subTaskId, mainTaskId, projectId) {
            const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 900 });
            const formData = new FormData();
            formData.append('task_id', subTaskId);
            formData.append('progress', val);

            fetch('process/update_subtask.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Toast.fire({ icon: 'success', title: 'KPI Tersimpan' });

                    // Update state lokal di memory JS
                    if (projectTasksStore[projectId]) {
                        const sItem = projectTasksStore[projectId].find(t => String(t.task_id) === String(subTaskId));
                        if (sItem) sItem.progress_percent = parseInt(val);

                        const mItem = projectTasksStore[projectId].find(t => String(t.task_id) === String(mainTaskId));
                        if (mItem) mItem.progress_percent = parseInt(data.main_task_progress);
                    }

                    const mBadge = document.getElementById('drawer-mtask-pct-' + mainTaskId);
                    // if (mBadge) mBadge.innerText = data.main_task_progress + '%';
                    if (mBadge) {
                        mBadge.innerText = data.main_task_progress + '%';
                        mBadge.className = 'text-xs font-bold font-mono px-2.5 py-0.5 rounded border ' + getSubPctBadgeClass(data.main_task_progress);
                    }

                    updateDrawerSummaryUI(projectId, data.project_progress);

                    if (data.project_progress == 100) {
                        Swal.fire({
                            title: 'Project Selesai 100%!',
                            text: 'Seluruh WBS selesai. Halaman akan dimuat ulang ke kolom Done.',
                            icon: 'success', background: '#1e293b', color: '#fff', timer: 1600, showConfirmButton: false
                        }).then(() => window.location.reload());
                    }
                }
            });
        }

        function promptAddTask(projectId, parentId, titleLabel) {
            Swal.fire({
                html: `
                    <div class="text-left">
                        <div class="flex items-center gap-2.5 mb-3 pb-2.5 border-b border-slate-800">
                            <div class="w-8 h-8 rounded-lg bg-indigo-500/15 border border-indigo-500/30 flex items-center justify-center text-indigo-400 shrink-0">
                                <i class="fas fa-plus text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-white leading-tight">Tambah Item WBS</h3>
                                <p class="text-[11px] text-slate-400 truncate">${escapeHtml(titleLabel)}</p>
                            </div>
                        </div>
                        <label class="block text-[11px] font-medium text-slate-400 mb-1.5">Nama Item Pekerjaan</label>
                        <input id="swal-wbs-input" type="text" placeholder="Contoh: Pemasangan Panel & Wiring..." 
                            class="w-full bg-slate-950 border border-slate-700 focus:border-indigo-500 rounded-lg px-3 py-2 text-xs text-white placeholder-slate-500 focus:outline-none transition">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-save mr-1.5"></i> Simpan',
                cancelButtonText: 'Batal',
                background: '#0f172a',
                color: '#f8fafc',
                width: '400px',
                padding: '1.25rem',
                buttonsStyling: false,
                customClass: {
                    popup: 'border border-slate-700/80 rounded-xl shadow-2xl',
                    actions: 'w-full flex gap-2 mt-4 pt-3 border-t border-slate-800 justify-end',
                    confirmButton: 'bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-medium px-4 py-2 rounded-lg transition cursor-pointer shadow-lg shadow-indigo-600/20',
                    cancelButton: 'bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium px-3.5 py-2 rounded-lg transition cursor-pointer'
                },
                didOpen: () => {
                    const input = document.getElementById('swal-wbs-input');
                    if (input) {
                        input.focus();
                        input.addEventListener('keydown', (e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                Swal.clickConfirm();
                            }
                        });
                    }
                },
                preConfirm: () => {
                    const val = document.getElementById('swal-wbs-input').value.trim();
                    if (!val) {
                        Swal.showValidationMessage('Nama pekerjaan tidak boleh kosong');
                        return false;
                    }
                    return val;
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    const formData = new FormData();
                    formData.append('action', 'add_task');
                    formData.append('project_id', projectId);
                    if (parentId) formData.append('parent_id', parentId);
                    formData.append('task_name', result.value);

                    fetch('process/manage_project_task.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            if (!projectTasksStore[projectId]) projectTasksStore[projectId] = [];
                            projectTasksStore[projectId].push({
                                task_id: data.task_id,
                                project_id: projectId,
                                parent_id: parentId ? String(parentId) : null,
                                task_name: data.task_name,
                                progress_percent: 0
                            });

                            if (parentId) {
                                const mItem = projectTasksStore[projectId].find(t => String(t.task_id) === String(parentId));
                                if (mItem) mItem.progress_percent = data.main_task_progress;
                            }

                            renderDrawerWbsTree(projectId);
                            const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 900 });
                            Toast.fire({ icon: 'success', title: 'Item Ditambahkan' });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        function deleteTaskItem(taskId) {
            Swal.fire({
                title: 'Hapus Item WBS?',
                text: 'Persentase KPI project akan dihitung ulang otomatis.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal',
                background: '#0f172a',
                color: '#f8fafc'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_task');
                    formData.append('task_id', taskId);

                    fetch('process/manage_project_task.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            const pId = data.project_id;
                            if (projectTasksStore[pId]) {
                                projectTasksStore[pId] = projectTasksStore[pId].filter(
                                    t => String(t.task_id) !== String(taskId) && String(t.parent_id) !== String(taskId)
                                );
                                if (data.parent_id) {
                                    const mItem = projectTasksStore[pId].find(t => String(t.task_id) === String(data.parent_id));
                                    if (mItem) mItem.progress_percent = data.main_task_progress;
                                }
                            }

                            renderDrawerWbsTree(pId);
                            const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 900 });
                            Toast.fire({ icon: 'success', title: 'Item Dihapus' });
                        }
                    });
                }
            });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.innerText = text;
            return div.innerHTML;
        }

        function getSubPctBadgeClass(pct) {
            pct = parseInt(pct || 0);
            if (pct === 100) return 'text-emerald-400 bg-emerald-500/15 border-emerald-500/30';
            if (pct >= 50)   return 'text-cyan-400 bg-cyan-500/15 border-cyan-500/30';
            if (pct > 0)     return 'text-amber-400 bg-amber-500/15 border-amber-500/30';
            return 'text-slate-400 bg-slate-800 border-slate-700';
        }
    </script>
</body>
</html>