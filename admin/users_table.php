<?php
// the table of customers shown on admin.php and admin_users.php; needs $users
if (!defined("LB_ROOT")) {
    http_response_code(404);
    exit;
}
?>
        <div class="table_wrap">
            <table class="show_records many_columns" border="1">
            <thead>
                <tr><th colspan="11" style="text-align:center">Users</th></tr>
                <tr>
                <th>ID</th>
                <th>Username</th>
                <th>First Name</th>
                <th>Last Name</th>
                <th>Surname</th>
                <th>Date of Birth</th>
                <th>National ID No.</th>
                <th>Email Address</th>
                <th>Phone Number</th>
                <th>Date of Registration</th>
                <th>Account Balance</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $row) { ?>
                    <tr>
                    <td data-label="ID"><?php echo e($row['id']) ?></td>
                    <td data-label="Username"><?php echo e($row['username']) ?></td>
                    <td data-label="First Name"><?php echo e($row['first_name']) ?></td>
                    <td data-label="Last Name"><?php echo e($row['last_name']) ?></td>
                    <td data-label="Surname"><?php echo e($row['surname']) ?></td>
                    <td data-label="Date of Birth"><?php echo e($row['date_of_birth']) ?></td>
                    <td data-label="National ID No."><?php echo e($row['national_id_no']) ?></td>
                    <td data-label="Email Address"><?php echo e($row['email_address']) ?></td>
                    <td data-label="Phone Number"><?php echo e($row['phone_number']) ?></td>
                    <td data-label="Date of Registration"><?php echo e($row['date_of_registration']) ?></td>
                    <td data-label="Account Balance"><?php echo number_format($row['balance'], 2) ?></td>
                    </tr>
                <?php } ?>
                <?php if (!$users) { ?>
                    <tr><td colspan="11">No users found.</td></tr>
                <?php } ?>
                <tr style="background-color: #f2f2f2;">
                    <td colspan="9" class="spacer"></td>
                    <td>Number of Users: <?php echo count($users) ?></td>
                    <td>Total Amount: <?php echo number_format(array_sum(array_column($users, 'balance')), 2) ?></td>
                </tr>
            </tbody>
            </table>
        </div>
