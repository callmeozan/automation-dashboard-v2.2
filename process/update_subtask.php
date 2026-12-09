<?php
include '../layouts/auth_and_config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task_id  = intval($_POST['task_id'] ?? 0);
    $progress = min(100, max(0, intval($_POST['progress'] ?? 0)));

    if ($task_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Task ID']);
        exit;
    }

    // 1. Update Progress Sub-Task (Level 3)
    mysqli_query($conn, "UPDATE tb_project_tasks SET progress_percent = $progress WHERE task_id = $task_id");

    // Ambil data parent_id & project_id
    $qTask = mysqli_query($conn, "SELECT parent_id, project_id FROM tb_project_tasks WHERE task_id = $task_id");
    $rTask = mysqli_fetch_assoc($qTask);
    $parentId  = $rTask['parent_id'];
    $projectId = $rTask['project_id'];

    // 2. Hitung Ulang Main Task (Level 2) dari Rata-rata Sub-Task
    $avgParent = 0;
    if ($parentId) {
        $qAvgParent = mysqli_query($conn, "SELECT AVG(progress_percent) as avg_prog FROM tb_project_tasks WHERE parent_id = $parentId");
        $avgParent  = round(mysqli_fetch_assoc($qAvgParent)['avg_prog'] ?? 0);
        mysqli_query($conn, "UPDATE tb_project_tasks SET progress_percent = $avgParent WHERE task_id = $parentId");
    }

    // 3. Hitung Ulang Project Utama (Level 1) dari Rata-rata Main Task
    $qAvgProj = mysqli_query($conn, "SELECT AVG(progress_percent) as avg_prog FROM tb_project_tasks WHERE project_id = $projectId AND parent_id IS NULL");
    $avgProj  = round(mysqli_fetch_assoc($qAvgProj)['avg_prog'] ?? 0);

    // Update Status Otomatis jika Progress Mencapai 100%
    $statusSql = "";
    if ($avgProj == 100) {
        $statusSql = ", status = 'Done'";
    } elseif ($avgProj > 0) {
        $statusSql = ", status = 'In Progress'";
    }

    mysqli_query($conn, "UPDATE tb_projects SET progress_percent = $avgProj $statusSql WHERE project_id = $projectId");

    echo json_encode([
        'status' => 'success',
        'main_task_progress' => $avgParent,
        'project_progress'   => $avgProj
    ]);
    exit;
}