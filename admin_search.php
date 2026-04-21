<?php
/**
 * Admin Search & Filter Bookings
 * Allows admin to search and filter bookings with live AJAX search
 */

require_once 'config/db.php';
$page_title = 'Search & Filter Bookings';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: admin_login.php');
    exit();
}

include 'includes/header.php';

// Get filter parameters
$search_name = isset($_GET['search_name']) ? sanitize($_GET['search_name']) : '';
$search_date = isset($_GET['search_date']) ? sanitize($_GET['search_date']) : '';
$filter_category = isset($_GET['filter_category']) ? sanitize($_GET['filter_category']) : '';
$filter_status = isset($_GET['filter_status']) ? sanitize($_GET['filter_status']) : '';

// Build dynamic SQL query with prepared statement
$sql = "SELECT b.*, u.fullname, u.username, u.phone 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        WHERE 1=1";
$params = array();
$types = "";

if (!empty($search_name)) {
    $sql .= " AND u.fullname LIKE ?";
    $params[] = "%$search_name%";
    $types .= "s";
}

if (!empty($search_date)) {
    $sql .= " AND DATE(b.visit_date) = ?";
    $params[] = $search_date;
    $types .= "s";
}

if (!empty($filter_category)) {
    $sql .= " AND b.ticket_type = ?";
    $params[] = $filter_category;
    $types .= "s";
}

if (!empty($filter_status)) {
    $sql .= " AND b.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$sql .= " ORDER BY b.book_date DESC";

// Execute query with parameters
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        mysqli_stmt_close($stmt);
    } else {
        $result = false;
    }
} else {
    $result = mysqli_query($conn, $sql);
}

// Get distinct categories for filter dropdown
$cat_sql = "SELECT DISTINCT ticket_type FROM bookings ORDER BY ticket_type";
$categories = mysqli_query($conn, $cat_sql);

// Status options
$statuses = array('pending', 'paid', 'confirmed');
?>

<div class="container py-4">
    <h4 class="mb-4"><i class="fas fa-search"></i> Search & Filter Bookings</h4>
    
    <!-- Search Form -->
    <div class="card shadow mb-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="fas fa-filter"></i> Search Criteria</h5>
        </div>
        <div class="card-body">
            <form method="get" class="row g-3" id="searchForm">
                <div class="col-md-3">
                    <label class="form-label">Customer Name</label>
                    <input type="text" name="search_name" id="liveSearch" class="form-control" 
                           placeholder="Type to search..." value="<?php echo htmlspecialchars($search_name); ?>"
                           autocomplete="off">
                    <small class="text-muted text-success">Live search - results update as you type</small>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Visit Date</label>
                    <input type="date" name="search_date" id="searchDate" class="form-control" 
                           value="<?php echo htmlspecialchars($search_date); ?>">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Ticket Category</label>
                    <select name="filter_category" id="filterCategory" class="form-select">
                        <option value="">All Categories</option>
                        <?php if($categories && mysqli_num_rows($categories) > 0): ?>
                            <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo htmlspecialchars($cat['ticket_type']); ?>" 
                                    <?php echo ($filter_category == $cat['ticket_type']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['ticket_type']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="filter_status" id="filterStatus" class="form-select">
                        <option value="">All Status</option>
                        <?php foreach($statuses as $status): ?>
                            <option value="<?php echo $status; ?>" <?php echo ($filter_status == $status) ? 'selected' : ''; ?>>
                                <?php echo ucfirst($status); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="admin_search.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                    <button type="button" id="clearSearchBtn" class="btn btn-outline-danger">
                        <i class="fas fa-times"></i> Clear
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Results -->
    <div class="card shadow">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">Search Results <span id="resultCount"></span></h5>
        </div>
        <div class="card-body">
            <div id="loadingIndicator" class="text-center py-3" style="display: none;">
                <i class="fas fa-spinner fa-spin"></i> Loading...
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="resultsTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Booking ID</th>
                            <th>Customer Name</th>
                            <th>Visit Date</th>
                            <th>Ticket Type</th>
                            <th>Quantity</th>
                            <th>Total (RM)</th>
                            <th>Booking Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php if($result && mysqli_num_rows($result) > 0): ?>
                            <?php $row_num = 1; while($booking = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $row_num++; ?></td>
                                <td>#<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($booking['fullname']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($booking['visit_date'])); ?></td>
                                <td><?php echo htmlspecialchars($booking['ticket_type']); ?></td>
                                <td><?php echo $booking['quantity']; ?></td>
                                <td><?php echo number_format($booking['total'], 2); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($booking['book_date'])); ?></td>
                                <td>
                                    <?php
                                    $status_class = getStatusClass($booking['status']);
                                    $status_text = getStatusText($booking['status']);
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                
                                
                                <td>
                                    <a href="print.php?id=<?php echo $booking['id']; ?>" 
                                       class="btn btn-sm btn-info" target="_blank">
                                        <i class="fas fa-print"></i> Print
                                    </a>
                                
                              
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center">No bookings found matching your criteria</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- AJAX Live Search Script -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    let searchTimeout;
    
    // Live search function
    function performLiveSearch() {
        let searchTerm = $('#liveSearch').val();
        
        // Don't search if term is too short and not empty
        if (searchTerm.length > 0 && searchTerm.length < 2) {
            return;
        }
        
        // If search is empty, reload page to show all results
        if (searchTerm.length === 0) {
            window.location.href = 'admin_search.php';
            return;
        }
        
        // Show loading indicator
        $('#loadingIndicator').show();
        $('#tableBody').html('<tr><td colspan="10" class="text-center"><i class="fas fa-spinner fa-spin"></i> Searching...</td></tr>');
        
        // Make AJAX request
        $.ajax({
            url: 'ajax_search.php',
            type: 'GET',
            data: { search: searchTerm },
            dataType: 'json',
            timeout: 10000,
            success: function(response) {
                $('#loadingIndicator').hide();
                
                if (response.error) {
                    $('#tableBody').html('<tr><td colspan="10" class="text-center text-danger">Error: ' + response.error + '</td></tr>');
                    $('#resultCount').text('');
                    return;
                }
                
                if (!response.bookings || response.bookings.length === 0) {
                    $('#tableBody').html('<tr><td colspan="10" class="text-center">No bookings found for "' + escapeHtml(searchTerm) + '"</td></tr>');
                    $('#resultCount').text('(0 results)');
                    return;
                }
                
                // Build table rows with sequential row numbers
                let html = '';
                for (let i = 0; i < response.bookings.length; i++) {
                    let booking = response.bookings[i];
                    let statusClass = '';
                    let statusText = '';
                    
                    if (booking.status === 'confirmed') {
                        statusClass = 'bg-success';
                        statusText = 'Confirmed';
                    } else if (booking.status === 'paid') {
                        statusClass = 'bg-info';
                        statusText = 'Paid';
                    } else {
                        statusClass = 'bg-warning';
                        statusText = 'Pending';
                    }
                    
                    html += '<tr>';
                    html += '<td>' + (i + 1) + '</td>';
                    html += '<td>#' + String(booking.id).padStart(4, '0') + '</td>';
                    html += '<td>' + escapeHtml(booking.fullname) + '</td>';
                    html += '<td>' + escapeHtml(booking.visit_date) + '</td>';
                    html += '<td>' + escapeHtml(booking.ticket_type) + '</td>';
                    html += '<td>' + booking.quantity + '</td>';
                    html += '<td>' + parseFloat(booking.total).toFixed(2) + '</td>';
                    html += '<td>' + escapeHtml(booking.book_date) + '</td>';
                    html += '<td><span class="badge ' + statusClass + '">' + statusText + '</span></td>';
                    html += '<td><a href="print.php?id=' + booking.id + '" class="btn btn-sm btn-info" target="_blank"><i class="fas fa-print"></i> Print</a></td>';
                    html += '</tr>';
                }
                
                $('#tableBody').html(html);
                $('#resultCount').text('(' + response.total + ' results)');
            },
            error: function(xhr, status, error) {
                $('#loadingIndicator').hide();
                console.log('AJAX Error:', status, error);
                $('#tableBody').html('<tr><td colspan="10" class="text-center text-danger">AJAX Error: ' + error + '</td></tr>');
            }
        });
    }
    
    // Helper function to escape HTML
    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    // Clear search button
    $('#clearSearchBtn').on('click', function() {
        $('#liveSearch').val('');
        $('#searchDate').val('');
        $('#filterCategory').val('');
        $('#filterStatus').val('');
        window.location.href = 'admin_search.php';
    });
    
    // Live search on input with debounce
    $('#liveSearch').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(performLiveSearch, 500);
    });
    
    // Regular search on submit (for other filters)
    $('#searchForm').on('submit', function(e) {
        e.preventDefault();
        let params = [];
        if ($('#liveSearch').val()) params.push('search_name=' + encodeURIComponent($('#liveSearch').val()));
        if ($('#searchDate').val()) params.push('search_date=' + encodeURIComponent($('#searchDate').val()));
        if ($('#filterCategory').val()) params.push('filter_category=' + encodeURIComponent($('#filterCategory').val()));
        if ($('#filterStatus').val()) params.push('filter_status=' + encodeURIComponent($('#filterStatus').val()));
        
        window.location.href = 'admin_search.php?' + params.join('&');
    });
});
</script>

<?php include 'includes/footer.php'; ?>