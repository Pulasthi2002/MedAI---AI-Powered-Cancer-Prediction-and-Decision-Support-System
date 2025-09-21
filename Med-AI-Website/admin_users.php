<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

include 'config.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$searchCondition = '';
$searchParams = [];

if (!empty($search)) {
    $searchCondition = "WHERE (name LIKE ? OR email LIKE ?)";
    $searchParams = ["%$search%", "%$search%"];
}

// Role filter
$role = isset($_GET['role']) ? $_GET['role'] : '';
if (!empty($role)) {
    if (empty($searchCondition)) {
        $searchCondition = "WHERE role = ?";
    } else {
        $searchCondition .= " AND role = ?";
    }
    $searchParams[] = $role;
}

// Get total users count
$countSql = "SELECT COUNT(*) as total FROM users $searchCondition";
$countStmt = $conn->prepare($countSql);

if (!empty($searchParams)) {
    $countStmt->bind_param(str_repeat('s', count($searchParams)), ...$searchParams);
}

$countStmt->execute();
$totalResult = $countStmt->get_result()->fetch_assoc();
$totalUsers = $totalResult['total'];
$totalPages = ceil($totalUsers / $limit);

// Get users with pagination
$usersSql = "SELECT * FROM users $searchCondition ORDER BY created_at DESC LIMIT ? OFFSET ?";
$usersStmt = $conn->prepare($usersSql);

$bindTypes = str_repeat('s', count($searchParams)) . 'ii';
$bindParams = array_merge($searchParams, [$limit, $offset]);

$usersStmt->bind_param($bindTypes, ...$bindParams);
$usersStmt->execute();
$users = $usersStmt->get_result();
?>

<div class="page-header">
    <h1 class="page-title">User Management</h1>
    <div class="page-actions">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus me-2"></i> Add New User
        </button>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Users</h5>
        <div class="d-flex gap-2">
            <form class="d-flex" id="searchForm">
                <div class="input-group">
                    <input type="text" class="form-control" id="searchUsers" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-outline-secondary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
                <ul class="dropdown-menu" aria-labelledby="filterDropdown">
                    <li><a class="dropdown-item <?php echo empty($role) ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>">All Users</a></li>
                    <li><a class="dropdown-item <?php echo $role === 'admin' ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>role=admin">Administrators</a></li>
                    <li><a class="dropdown-item <?php echo $role === 'doctor' ? 'active' : ''; ?>" href="?<?php echo !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>role=doctor">Doctors</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users->num_rows > 0): ?>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <?php echo substr($user['name'], 0, 1); ?>
                                        </div>
                                        <div>
                                            <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                            <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-role <?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <span class="badge bg-success">Active</span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-primary view-user" data-id="<?php echo $user['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary edit-user" data-id="<?php echo $user['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-user" data-id="<?php echo $user['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPages > 1): ?>
            <nav aria-label="User pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($role) ? '&role=' . urlencode($role) : ''; ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($role) ? '&role=' . urlencode($role) : ''; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($role) ? '&role=' . urlencode($role) : ''; ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addUserForm">
                    <div class="mb-3">
                        <label for="addUserName" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="addUserName" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="addUserEmail" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="addUserEmail" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="addUserPassword" class="form-label">Password</label>
                        <input type="password" class="form-control" id="addUserPassword" name="password" required minlength="8">
                        <div class="form-text">Password must be at least 8 characters long.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="addUserRole" class="form-label">Role</label>
                        <select class="form-select" id="addUserRole" name="role" required>
                            <option value="" selected disabled>Select role</option>
                            <option value="doctor">Doctor</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveNewUserBtn">
                    <i class="fas fa-save me-2"></i> Save User
                </button>
            </div>
        </div>
    </div>
</div>

<!-- View User Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewUserModalLabel">User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <div class="user-avatar mx-auto" style="width: 80px; height: 80px; font-size: 2rem;" id="modalUserAvatar"></div>
                    <h5 class="mt-3 mb-1" id="modalUserName"></h5>
                    <span class="badge-role" id="modalUserRole"></span>
                </div>
                
                <div class="mb-3">
                                        <label class="form-label">Email</label>
                    <input type="text" class="form-control" id="modalUserEmail" readonly>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Joined</label>
                    <input type="text" class="form-control" id="modalUserJoined" readonly>
                </div>
                
                <div id="doctorStatsSection" style="display: none;">
                    <h6 class="mt-4">Doctor Statistics</h6>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="small text-muted">Total Predictions</div>
                                <div class="fs-5 fw-bold" id="modalDoctorPredictions">0</div>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="small text-muted">Malignant Cases</div>
                                <div class="fs-5 fw-bold" id="modalDoctorMalignant">0</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="editUserBtn">
                    <i class="fas fa-edit me-2"></i> Edit User
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editUserForm">
                    <input type="hidden" id="editUserId" name="id">
                    
                    <div class="mb-3">
                        <label for="editUserName" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="editUserName" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editUserEmail" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="editUserEmail" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editUserPassword" class="form-label">New Password (leave blank to keep current)</label>
                        <input type="password" class="form-control" id="editUserPassword" name="password" minlength="8">
                        <div class="form-text">Password must be at least 8 characters long.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editUserRole" class="form-label">Role</label>
                        <select class="form-select" id="editUserRole" name="role" required>
                            <option value="doctor">Doctor</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="updateUserBtn">
                    <i class="fas fa-save me-2"></i> Update User
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteUserModalLabel">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this user? This action cannot be undone.</p>
                <p class="text-danger"><strong>Warning:</strong> Deleting a doctor will also delete all their predictions.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteUserBtn">
                    <i class="fas fa-trash me-2"></i> Delete User
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // View user
    $('.view-user').on('click', function() {
        const userId = $(this).data('id');
        
        // Fetch user details
        $.ajax({
            url: 'processes/get_user.php',
            type: 'GET',
            data: { id: userId },
            dataType: 'json',
            success: function(user) {
                // Populate modal
                $('#modalUserAvatar').text(user.name.charAt(0));
                $('#modalUserName').text(user.name);
                $('#modalUserRole').text(user.role.charAt(0).toUpperCase() + user.role.slice(1));
                $('#modalUserRole').removeClass().addClass('badge-role ' + user.role);
                $('#modalUserEmail').val(user.email);
                $('#modalUserJoined').val(new Date(user.created_at).toLocaleString());
                
                // Show doctor stats if applicable
                if (user.role === 'doctor') {
                    $('#modalDoctorPredictions').text(user.stats.total_predictions || 0);
                    $('#modalDoctorMalignant').text(user.stats.malignant_cases || 0);
                    $('#doctorStatsSection').show();
                } else {
                    $('#doctorStatsSection').hide();
                }
                
                // Set edit button data
                $('#editUserBtn').data('id', userId);
                
                // Show modal
                $('#viewUserModal').modal('show');
            },
            error: function() {
                alert('Error fetching user details.');
            }
        });
    });
    
    // Edit user button in view modal
    $('#editUserBtn').on('click', function() {
        const userId = $(this).data('id');
        
        // Hide view modal
        $('#viewUserModal').modal('hide');
        
        // Fetch user details for edit
        $.ajax({
            url: 'processes/get_user.php',
            type: 'GET',
            data: { id: userId },
            dataType: 'json',
            success: function(user) {
                // Populate edit form
                $('#editUserId').val(user.id);
                $('#editUserName').val(user.name);
                $('#editUserEmail').val(user.email);
                $('#editUserPassword').val('');
                $('#editUserRole').val(user.role);
                
                // Show edit modal
                $('#editUserModal').modal('show');
            },
            error: function() {
                alert('Error fetching user details for editing.');
            }
        });
    });
    
    // Edit user directly
    $('.edit-user').on('click', function() {
        const userId = $(this).data('id');
        
        // Fetch user details for edit
        $.ajax({
            url: 'processes/get_user.php',
            type: 'GET',
            data: { id: userId },
            dataType: 'json',
            success: function(user) {
                // Populate edit form
                $('#editUserId').val(user.id);
                $('#editUserName').val(user.name);
                $('#editUserEmail').val(user.email);
                $('#editUserPassword').val('');
                $('#editUserRole').val(user.role);
                
                // Show edit modal
                $('#editUserModal').modal('show');
            },
            error: function() {
                alert('Error fetching user details for editing.');
            }
        });
    });
    
    // Update user
    $('#updateUserBtn').on('click', function() {
        // Validate form
        if (!$('#editUserForm')[0].checkValidity()) {
            $('#editUserForm')[0].reportValidity();
            return;
        }
        
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<i class="fas fa-spinner fa-spin me-2"></i> Updating...');
        
        // Submit form
        $.ajax({
            url: 'processes/update_user.php',
            type: 'POST',
            data: $('#editUserForm').serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Close modal
                    $('#editUserModal').modal('hide');
                    
                    // Reload page
                    loadPage('users');
                } else {
                    alert('Error: ' + response.message);
                    
                    // Reset button
                    $('#updateUserBtn').prop('disabled', false);
                    $('#updateUserBtn').html('<i class="fas fa-save me-2"></i> Update User');
                }
            },
            error: function() {
                alert('Error updating user.');
                
                // Reset button
                $('#updateUserBtn').prop('disabled', false);
                $('#updateUserBtn').html('<i class="fas fa-save me-2"></i> Update User');
            }
        });
    });
    
    // Add new user
    $('#saveNewUserBtn').on('click', function() {
        // Validate form
        if (!$('#addUserForm')[0].checkValidity()) {
            $('#addUserForm')[0].reportValidity();
            return;
        }
        
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<i class="fas fa-spinner fa-spin me-2"></i> Saving...');
        
        // Submit form
        $.ajax({
            url: 'processes/add_user.php',
            type: 'POST',
            data: $('#addUserForm').serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Close modal
                    $('#addUserModal').modal('hide');
                    
                    // Reload page
                    loadPage('users');
                } else {
                    alert('Error: ' + response.message);
                    
                    // Reset button
                    $('#saveNewUserBtn').prop('disabled', false);
                    $('#saveNewUserBtn').html('<i class="fas fa-save me-2"></i> Save User');
                }
            },
            error: function() {
                alert('Error adding user.');
                
                // Reset button
                $('#saveNewUserBtn').prop('disabled', false);
                $('#saveNewUserBtn').html('<i class="fas fa-save me-2"></i> Save User');
            }
        });
    });
    
    // Delete user
    $('.delete-user').on('click', function() {
        const userId = $(this).data('id');
        
        // Set delete button data
        $('#confirmDeleteUserBtn').data('id', userId);
        
        // Show confirmation modal
        $('#deleteUserModal').modal('show');
    });
    
    // Confirm delete user
    $('#confirmDeleteUserBtn').on('click', function() {
        const userId = $(this).data('id');
        
        // Show loading state
        $(this).prop('disabled', true);
        $(this).html('<i class="fas fa-spinner fa-spin me-2"></i> Deleting...');
        
        // Delete user
        $.ajax({
            url: 'processes/delete_user.php',
            type: 'POST',
            data: { id: userId },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Close modal
                    $('#deleteUserModal').modal('hide');
                    
                    // Reload page
                    loadPage('users');
                } else {
                    alert('Error: ' + response.message);
                    
                    // Reset button
                    $('#confirmDeleteUserBtn').prop('disabled', false);
                    $('#confirmDeleteUserBtn').html('<i class="fas fa-trash me-2"></i> Delete User');
                }
            },
            error: function() {
                alert('Error deleting user.');
                
                // Reset button
                $('#confirmDeleteUserBtn').prop('disabled', false);
                $('#confirmDeleteUserBtn').html('<i class="fas fa-trash me-2"></i> Delete User');
            }
        });
    });
    
    // Search form submission
    $('#searchForm').on('submit', function(e) {
        e.preventDefault();
        
        const searchTerm = $('#searchUsers').val().trim();
        const currentUrl = new URL(window.location.href);
        
        // Update search parameter
        if (searchTerm) {
            currentUrl.searchParams.set('search', searchTerm);
        } else {
            currentUrl.searchParams.delete('search');
        }
        
        // Reset to page 1
        currentUrl.searchParams.set('page', '1');
        
        // Navigate to new URL
        window.location.href = currentUrl.toString();
    });
});
</script>

