<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toumai NGO — Field Agent Dashboard</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #0b74de;
            --primary-dark: #095bb4;
            --secondary: #10283a;
            --accent: #ff6b35;
            --light-bg: #f5f7fb;
            --card-radius: 12px;
            --shadow: 0 6px 18px rgba(19, 40, 59, 0.08);
        }
        
        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #333;
        }
        
        .topbar {
            background: var(--secondary);
            color: white;
            padding: 16px 24px;
            border-radius: 0 0 var(--card-radius) var(--card-radius);
            margin-bottom: 24px;
            box-shadow: var(--shadow);
        }
        
        .brand {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.2px;
        }
        
        .avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--primary);
        }
        
        .card {
            border: none;
            border-radius: var(--card-radius);
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(19, 40, 59, 0.12);
        }
        
        .stat-card {
            padding: 20px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 800;
            margin: 5px 0;
        }
        
        .stat-label {
            color: #6c757d;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .task-status {
            padding: 6px 12px;
            border-radius: 18px;
            font-weight: 600;
            font-size: 0.78rem;
            display: inline-block;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-in_progress { background: #d1ecf1; color: #0c5460; }
        .status-completed { background: #d4edda; color: #155724; }
        
        .distribution-status {
            padding: 6px 12px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.78rem;
        }
        
        .dist-pending { background: #fff3cd; color: #856404; }
        .dist-in_progress { background: #d1ecf1; color: #0c5460; }
        .dist-completed { background: #d4edda; color: #155724; }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-action {
            padding: 12px 18px;
            border-radius: 10px;
            font-weight: 600;
        }
        
        .nav-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #6c757d;
            font-weight: 600;
            padding: 12px 20px;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary);
            border-bottom: 3px solid var(--primary);
            background: transparent;
        }
        
        .inventory-item {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .inventory-item:last-child {
            border-bottom: none;
        }
        
        .beneficiary-img {
            width: 100%;
            max-width: 120px;
            border-radius: 8px;
            object-fit: cover;
            height: 120px;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--accent);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
        }
        
        @media (max-width: 768px) {
            .topbar {
                padding: 12px;
            }
            
            .btn-action {
                width: 100%;
                margin-bottom: 10px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <header class="topbar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <div class="brand">Toumai NGO <small class="opacity-75">Field Agent Dashboard</small></div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="position-relative me-2">
                <button class="btn btn-light btn-sm position-relative">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </button>
            </div>
            <div class="text-end me-2 text-white">
                <div class="fw-bold">Field Agent</div>
                <div class="small opacity-9">ID: AGT-2023-001</div>
            </div>
            <div class="avatar">FA</div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <!-- Left Sidebar - Stats and Inventory -->
            <div class="col-lg-3">
                <!-- Stats Cards -->
                <div class="card stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">BENEFICIARIES</div>
                            <div class="stat-value">42</div>
                            <div class="small text-success"><i class="fas fa-arrow-up"></i> 5% from last week</div>
                        </div>
                        <div class="stat-icon bg-primary text-white">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">ASSIGNED TASKS</div>
                            <div class="stat-value">8</div>
                            <div class="small text-warning">3 pending completion</div>
                        </div>
                        <div class="stat-icon bg-warning text-white">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">DISTRIBUTIONS</div>
                            <div class="stat-value">24</div>
                            <div class="small text-success">15 completed</div>
                        </div>
                        <div class="stat-icon bg-success text-white">
                            <i class="fas fa-truck"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Inventory Status -->
                <div class="card">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Inventory Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="inventory-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold">Rice</div>
                                <div class="small text-muted">600 kg remaining</div>
                            </div>
                            <span class="badge bg-warning">Low Stock</span>
                        </div>
                        
                        <div class="inventory-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold">Medicine</div>
                                <div class="small text-muted">250 units</div>
                            </div>
                            <span class="badge bg-success">In Stock</span>
                        </div>
                        
                        <div class="inventory-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold">Blankets</div>
                                <div class="small text-muted">75 units</div>
                            </div>
                            <span class="badge bg-success">In Stock</span>
                        </div>
                        
                        <div class="inventory-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold">Water</div>
                                <div class="small text-muted">300 liters</div>
                            </div>
                            <span class="badge bg-success">In Stock</span>
                        </div>
                        
                        <button class="btn btn-outline-primary btn-sm mt-2 w-100" data-bs-toggle="modal" data-bs-target="#requestSuppliesModal">
                            Request Additional Supplies
                        </button>
                    </div>
                </div>
                
                <!-- Communication Panel -->
                <div class="card">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Team Communication</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex mb-3">
                            <div class="flex-shrink-0">
                                <div class="avatar" style="width: 40px; height: 40px; font-size: 14px;">A</div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0">Admin Notification</h6>
                                <div class="text-muted small">New distribution schedule available</div>
                                <div class="text-muted small">2 hours ago</div>
                            </div>
                        </div>
                        
                        <div class="d-flex mb-3">
                            <div class="flex-shrink-0">
                                <div class="avatar" style="width: 40px; height: 40px; font-size: 14px;">V</div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0">Volunteer Team</h6>
                                <div class="text-muted small">Can anyone assist with Makeni distribution?</div>
                                <div class="text-muted small">Yesterday</div>
                            </div>
                        </div>
                        
                        <button class="btn btn-outline-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#sendMessageModal">
                            <i class="fas fa-paper-plane me-1"></i> Send Message
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Main Content Area -->
            <div class="col-lg-6">
                <!-- Beneficiary Information -->
                <div class="card">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Beneficiary Information</h5>
                        <a href="#" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-3 align-items-center">
                            <div>
                                <img src="https://placehold.co/120x120?text=Photo" alt="Beneficiary" class="beneficiary-img">
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="mb-1">Amina Jalloh</h5>
                                <div class="text-muted mb-2">Age: 32 • Location: Makeni • Family: 5 members</div>
                                <p class="mb-2"><strong>Needs:</strong> Food assistance, medical supplies, blankets</p>
                                <p class="mb-2"><strong>Last Distribution:</strong> Sep 15, 2023 (Food package)</p>
                                <div class="mt-3">
                                    <button class="btn btn-primary btn-sm">View Details</button>
                                    <button class="btn btn-outline-secondary btn-sm">Record Visit</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Distribution Tasks -->
                <div class="card">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Assigned Distribution Tasks</h5>
                        <a href="#" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs" id="distributionTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab">Pending (3)</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="progress-tab" data-bs-toggle="tab" data-bs-target="#progress" type="button" role="tab">In Progress (2)</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="completed-tab" data-bs-toggle="tab" data-bs-target="#completed" type="button" role="tab">Completed (15)</button>
                            </li>
                        </ul>
                        
                        <div class="tab-content mt-3" id="distributionTabContent">
                            <div class="tab-pane fade show active" id="pending" role="tabpanel">
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">Food Package Distribution</h6>
                                            <div class="text-muted small">Makeni Community Center • Due: Tomorrow</div>
                                            <div class="text-muted small">Beneficiaries: 12 families</div>
                                        </div>
                                        <div>
                                            <span class="distribution-status dist-pending">Pending</span>
                                            <button class="btn btn-sm btn-outline-primary ms-2" data-bs-toggle="modal" data-bs-target="#startDistributionModal">Start</button>
                                        </div>
                                    </div>
                                    
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">Medical Supplies Delivery</h6>
                                            <div class="text-muted small">Rogbaneh Village • Due: Sep 25</div>
                                            <div class="text-muted small">Beneficiaries: 8 families</div>
                                        </div>
                                        <div>
                                            <span class="distribution-status dist-pending">Pending</span>
                                            <button class="btn btn-sm btn-outline-primary ms-2" data-bs-toggle="modal" data-bs-target="#startDistributionModal">Start</button>
                                        </div>
                                    </div>
                                    
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">School Materials Distribution</h6>
                                            <div class="text-muted small">Lunsar Elementary • Due: Sep 28</div>
                                            <div class="text-muted small">Beneficiaries: 120 students</div>
                                        </div>
                                        <div>
                                            <span class="distribution-status dist-pending">Pending</span>
                                            <button class="btn btn-sm btn-outline-primary ms-2" data-bs-toggle="modal" data-bs-target="#startDistributionModal">Start</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="tab-pane fade" id="progress" role="tabpanel">
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">Water Purification Tablets</h6>
                                            <div class="text-muted small">Magburaka • Started: Today</div>
                                            <div class="text-muted small">Beneficiaries: 15 families</div>
                                        </div>
                                        <div>
                                            <span class="distribution-status dist-in_progress">In Progress</span>
                                            <button class="btn btn-sm btn-outline-success ms-2" data-bs-toggle="modal" data-bs-target="#completeDistributionModal">Complete</button>
                                        </div>
                                    </div>
                                    
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">Emergency Shelter Materials</h6>
                                            <div class="text-muted small">Kabala • Started: Yesterday</div>
                                            <div class="text-muted small">Beneficiaries: 5 families</div>
                                        </div>
                                        <div>
                                            <span class="distribution-status dist-in_progress">In Progress</span>
                                            <button class="btn btn-sm btn-outline-success ms-2" data-bs-toggle="modal" data-bs-target="#completeDistributionModal">Complete</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="tab-pane fade" id="completed" role="tabpanel">
                                <div class="text-center py-3">
                                    <p class="text-muted">15 distributions completed this month</p>
                                    <button class="btn btn-outline-primary">View Distribution History</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="action-buttons d-flex gap-3 mb-4">
                    <button class="btn btn-primary btn-action flex-fill" data-bs-toggle="modal" data-bs-target="#uploadProofModal">
                        <i class="fas fa-camera me-2"></i> Upload Proof
                    </button>
                    <button class="btn btn-info btn-action flex-fill" data-bs-toggle="modal" data-bs-target="#requestSuppliesModal">
                        <i class="fas fa-box me-2"></i> Request Supplies
                    </button>
                    <button class="btn btn-success btn-action flex-fill" data-bs-toggle="modal" data-bs-target="#sendMessageModal">
                        <i class="fas fa-paper-plane me-2"></i> Send Message
                    </button>
                </div>
            </div>
            
            <!-- Right Sidebar -->
            <div class="col-lg-3">
                <!-- Profile Management -->
                <div class="card">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Agent Profile</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="avatar mx-auto mb-3" style="width: 80px; height: 80px; font-size: 32px;">FA</div>
                        <h5>Field Agent</h5>
                        <div class="text-muted mb-3">ID: AGT-2023-001</div>
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-primary btn-sm">Update Profile</button>
                            <button class="btn btn-outline-secondary btn-sm">Change Password</button>
                            <button class="btn btn-outline-danger btn-sm">Logout</button>
                        </div>
                    </div>
                </div>
                
                <!-- Distribution Proof -->
                <div class="card">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Recent Distribution Proof</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3 text-center">
                            <img src="https://placehold.co/300x200?text=Distribution+Photo" alt="Distribution proof" class="img-fluid rounded mb-2">
                            <div class="text-muted small">Makeni Distribution - Sep 15, 2023</div>
                            <div class="text-muted small">GPS: 8.8847° N, 11.9997° W</div>
                        </div>
                        <button class="btn btn-outline-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#uploadProofModal">
                            <i class="fas fa-camera me-1"></i> Upload New Proof
                        </button>
                    </div>
                </div>
                
                <!-- Beneficiary Confirmations -->
                <div class="card">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Recent Confirmations</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="d-flex align-items-start">
                                <div class="flex-shrink-0">
                                    <div class="avatar" style="width: 40px; height: 40px; font-size: 14px;">A</div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0">Amina Jalloh</h6>
                                    <div class="text-muted small">"Received food package on Sep 15"</div>
                                    <div class="text-muted small">Signed with fingerprint</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex align-items-start">
                                <div class="flex-shrink-0">
                                    <div class="avatar" style="width: 40px; height: 40px; font-size: 14px;">M</div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0">Mohamed Bangura</h6>
                                    <div class="text-muted small">"Received medical supplies on Sep 10"</div>
                                    <div class="text-muted small">Photo confirmation</div>
                                </div>
                            </div>
                        </div>
                        
                        <button class="btn btn-outline-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#captureConfirmationModal">
                            <i class="fas fa-check-circle me-1"></i> Capture New Confirmation
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <!-- Upload Proof Modal -->
    <div class="modal fade" id="uploadProofModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload Distribution Proof</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="mb-3">
                            <label class="form-label">Select Distribution</label>
                            <select class="form-select" required>
                                <option value="">-- Select distribution --</option>
                                <option value="1">Food Package Distribution - Makeni</option>
                                <option value="2">Medical Supplies - Rogbaneh</option>
                                <option value="3">School Materials - Lunsar</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Upload Photo Proof</label>
                            <input type="file" class="form-control" accept="image/*" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">GPS Location</label>
                            <input type="text" class="form-control" id="gpsLocation" readonly>
                            <div class="form-text">Your current location will be automatically captured</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Upload Proof</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Request Supplies Modal -->
    <div class="modal fade" id="requestSuppliesModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Additional Supplies</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="mb-3">
                            <label class="form-label">Supply Type</label>
                            <select class="form-select" required>
                                <option value="">-- Select supply type --</option>
                                <option value="food">Food</option>
                                <option value="medicine">Medicine</option>
                                <option value="blankets">Blankets</option>
                                <option value="water">Water</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" class="form-control" min="1" value="10" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Urgency</label>
                            <select class="form-select" required>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning">Submit Request</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Send Message Modal -->
    <div class="modal fade" id="sendMessageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="mb-3">
                            <label class="form-label">Recipient</label>
                            <select class="form-select" required>
                                <option value="admin">Admin</option>
                                <option value="volunteers">Volunteers</option>
                                <option value="all">All Team Members</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" rows="4" required></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success">Send Message</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Capture Confirmation Modal -->
    <div class="modal fade" id="captureConfirmationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Capture Beneficiary Confirmation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="mb-3">
                            <label class="form-label">Select Beneficiary</label>
                            <select class="form-select" required>
                                <option value="">-- Select beneficiary --</option>
                                <option value="1">Amina Jalloh</option>
                                <option value="2">Mohamed Bangura</option>
                                <option value="3">Fatmata Sesay</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmation Method</label>
                            <select class="form-select" required>
                                <option value="signature">Signature</option>
                                <option value="fingerprint">Fingerprint</option>
                                <option value="photo">Photo</option>
                                <option value="voice">Voice Recording</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Upload Proof</label>
                            <input type="file" class="form-control" accept="image/*,audio/*" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmation Statement</label>
                            <textarea class="form-control" rows="2" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">GPS Location</label>
                            <input type="text" class="form-control" id="confirmationGps" readonly>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Submit Confirmation</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Simple GPS location capture
        document.addEventListener('DOMContentLoaded', function() {
            // Get GPS location for proof upload
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    document.getElementById('gpsLocation').value = 
                        position.coords.latitude.toFixed(6) + ', ' + position.coords.longitude.toFixed(6);
                    document.getElementById('confirmationGps').value = 
                        position.coords.latitude.toFixed(6) + ', ' + position.coords.longitude.toFixed(6);
                }, function(error) {
                    document.getElementById('gpsLocation').value = 'Location access denied';
                    document.getElementById('confirmationGps').value = 'Location access denied';
                });
            } else {
                document.getElementById('gpsLocation').value = 'Geolocation not supported';
                document.getElementById('confirmationGps').value = 'Geolocation not supported';
            }
            
            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });
        });
    </script>
</body>
</html>