<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once 'includes/field_functions.php';
require_once 'includes/field_header.php';

// Check if user is a field agent
if ($_SESSION['user_role'] !== 'field_officer') {
    header('Location: ../unauthorized.php');
    exit();
}

$agent_id = $_SESSION['user_id'];
$tasks = getFieldAgentTasks($agent_id);

// Handle task status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {
    $task_id = $_POST['task_id'];
    $status = $_POST['status'];
    $progress = $_POST['progress'];
    $note = $_POST['note'];
    
    // Update task in database
    $stmt = $pdo->prepare("
        UPDATE field_tasks 
        SET status = ?, updated_at = NOW() 
        WHERE id = ? AND assigned_to = ?
    ");
    $stmt->execute([$status, $task_id, $agent_id]);
    
    // Add task update
    $stmt = $pdo->prepare("
        INSERT INTO field_task_updates (task_id, updater_id, note, progress_percent) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$task_id, $agent_id, $note, $progress]);
    
    header("Location: tasks.php?updated=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks - Field Agent Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/field_header.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4>My Tasks</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['updated'])): ?>
                            <div class="alert alert-success">Task updated successfully!</div>
                        <?php endif; ?>
                        
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Description</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $task): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($task['title']); ?></td>
                                        <td><?php echo htmlspecialchars($task['description']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($task['due_date'])); ?></td>
                                        <td>
                                            <span class="task-status status-<?php echo $task['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#updateTaskModal" 
                                                data-task-id="<?php echo $task['id']; ?>">
                                                <i class="fas fa-edit"></i> Update
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Task Modal -->
    <div class="modal fade" id="updateTaskModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Task Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="tasks.php">
                    <div class="modal-body">
                        <input type="hidden" name="task_id" id="task_id">
                        <input type="hidden" name="update_task" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="assigned">Assigned</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="blocked">Blocked</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Progress (%)</label>
                            <input type="number" class="form-control" name="progress" min="0" max="100" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="note" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set task ID in modal
        var updateTaskModal = document.getElementById('updateTaskModal');
        updateTaskModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var taskId = button.getAttribute('data-task-id');
            var modalInput = updateTaskModal.querySelector('#task_id');
            modalInput.value = taskId;
        });
    </script>
</body>
</html>