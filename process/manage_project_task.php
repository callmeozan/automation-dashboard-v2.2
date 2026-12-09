<?php
include '../layouts/auth_and_config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

$action = $_POST['action'] ?? '';

// --- 1. TAMBAH TASK (MAIN TASK ATAU SUB-TASK) ---
if ($action === 'add_task') {
    $project_id = intval($_POST['project_id'] ?? 0);
    $parent_id  = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
    $parent_sql = $parent_id ? $parent_id : "NULL";
    $task_name  = mysqli_real_escape_string($conn, trim($_POST['task_name'] ?? ''));

    if ($project_id <= 0 || empty($task_name)) {
        echo json_encode(['status' => 'error', 'message' => 'Nama task tidak boleh kosong']);
        exit;
    }

    $sql = "INSERT INTO tb_project_tasks (project_id, parent_id, task_name, progress_percent) 
            VALUES ($project_id, $parent_sql, '$task_name', 0)";
    
    if (mysqli_query($conn, $sql)) {
        $newTaskId = mysqli_insert_id($conn);
        $kpi = recalculateProjectKPI($conn, $project_id, $parent_id);
        
        echo json_encode([
            'status'             => 'success',
            'task_id'            => $newTaskId,
            'task_name'          => htmlspecialchars(trim($_POST['task_name'])),
            'main_task_progress' => $kpi['main_task_progress'],
            'project_progress'   => $kpi['project_progress'],
            'total_main_tasks'   => $kpi['total_main_tasks']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
    exit;
}

// --- 2. HAPUS TASK ---
if ($action === 'delete_task') {
    $task_id = intval($_POST['task_id'] ?? 0);
    $qInfo = mysqli_query($conn, "SELECT project_id, parent_id FROM tb_project_tasks WHERE task_id = $task_id");
    $info = mysqli_fetch_assoc($qInfo);

    if ($info) {
        $projectId = $info['project_id'];
        $parentId  = $info['parent_id'];

        mysqli_query($conn, "DELETE FROM tb_project_tasks WHERE task_id = $task_id OR parent_id = $task_id");
        
        $kpi = recalculateProjectKPI($conn, $projectId, $parentId);
        echo json_encode([
            'status'             => 'success',
            'project_id'         => $projectId,
            'parent_id'          => $parentId,
            'main_task_progress' => $kpi['main_task_progress'],
            'project_progress'   => $kpi['project_progress'],
            'total_main_tasks'   => $kpi['total_main_tasks']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Task tidak ditemukan']);
    }
    exit;
}

// --- FUNGSI HITUNG ULANG KPI OTOMATIS ---
function recalculateProjectKPI($conn, $projectId, $parentId = null) {
    $avgParent = 0;
    if ($parentId) {
        $qAvgP = mysqli_query($conn, "SELECT AVG(progress_percent) as avg_p FROM tb_project_tasks WHERE parent_id = $parentId");
        $avgParent = round(mysqli_fetch_assoc($qAvgP)['avg_p'] ?? 0);
        mysqli_query($conn, "UPDATE tb_project_tasks SET progress_percent = $avgParent WHERE task_id = $parentId");
    }

    $qAvgProj = mysqli_query($conn, "SELECT AVG(progress_percent) as avg_proj, COUNT(*) as jml FROM tb_project_tasks WHERE project_id = $projectId AND parent_id IS NULL");
    $rProj    = mysqli_fetch_assoc($qAvgProj);
    $avgProj  = round($rProj['avg_proj'] ?? 0);
    $jmlTasks = intval($rProj['jml'] ?? 0);

    mysqli_query($conn, "UPDATE tb_projects SET progress_percent = $avgProj WHERE project_id = $projectId");

    return [
        'main_task_progress' => $avgParent,
        'project_progress'   => $avgProj,
        'total_main_tasks'   => $jmlTasks
    ];
}