<?php
$conn = new mysqli("localhost", "root", "", "health_admin");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success = "";
$error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role = $_POST['role'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $name = $_POST['name'];

    // Check if username exists
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $error = "Username already exists";
    } else {
        // Add user
        $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $username, $password, $role);
        $stmt->execute();
        $user_id = $conn->insert_id;

        if ($role == 'patient') {
            $dob = $_POST['dob'];
            $sql = "INSERT INTO patients (user_id, name, dob) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $user_id, $name, $dob);
            if ($stmt->execute()) {
                $success = "Patient registered successfully";
            } else {
                $error = "Error registering patient";
            }
        } elseif ($role == 'doctor') {
            $specialty = $_POST['specialty'];
            $permanent_bill = $_POST['permanent_bill'];
            $sql = "INSERT INTO doctors (user_id, name, specialty, permanent_bill) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("issd", $user_id, $name, $specialty, $permanent_bill);
            if ($stmt->execute()) {
                $success = "Doctor registered successfully";
            } else {
                $error = "Error registering doctor";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #E6ECEC;
            background-image: url('images/background.jpg');
            background-attachment: fixed;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-color: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .register-container {
            background: #FFFFFF;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 300px;
            text-align: center;
        }
        h2 {
            margin-bottom: 20px;
            color: #333333;
        }
        input, select, button {
            padding: 10px;
            margin: 10px 0;
            width: 100%;
            box-sizing: border-box;
            background-color: #F5F9F9;
            border: 1px solid #007B82;
            color: #333333;
        }
        button {
            background: #007B82;
            color: #FFFFFF;
            border: none;
            cursor: pointer;
            border-radius: 3px;
        }
        button:hover {
            background: #00555B;
        }
        p.success {
            color: #28A745;
            margin: 10px 0;
        }
        p.error {
            color: #DC3545;
            margin: 10px 0;
        }
        a {
            display: inline-block;
            margin-top: 10px;
            color: #007B82;
            text-decoration: none;
        }
        a:hover {
            color: #00555B;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>Register</h2>
        <form action="register.php" method="POST">
            <select name="role" id="role" required onchange="toggleFields()">
                <option value="">Select Role</option>
                <option value="patient">Patient</option>
                <option value="doctor">Doctor</option>
            </select>
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="text" name="name" placeholder="Name" required>
            <input type="date" name="dob" id="dob" placeholder="Date of Birth" style="display: none;">
            <input type="text" name="specialty" id="specialty" placeholder="Specialty" style="display: none;">
            <input type="number" name="permanent_bill" id="permanent_bill" placeholder="Permanent Visiting Bill" step="0.01" style="display: none;">
            <button type="submit">Register</button>
        </form>
        <?php if ($success) { ?>
            <p class="success"><?php echo htmlspecialchars($success); ?></p>
            <a href="index.html">Go to Login</a>
        <?php } elseif ($error) { ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php } else { ?>
            <a href="index.html">Back to Login</a>
        <?php } ?>
        <script>
            function toggleFields() {
                var role = document.getElementById("role").value;
                document.getElementById("dob").style.display = role === "patient" ? "block" : "none";
                document.getElementById("specialty").style.display = role === "doctor" ? "block" : "none";
                document.getElementById("permanent_bill").style.display = role === "doctor" ? "block" : "none";
                document.getElementById("dob").required = role === "patient";
                document.getElementById("specialty").required = role === "doctor";
                document.getElementById("permanent_bill").required = role === "doctor";
            }
        </script>
    </div>
</body>
</html>
<?php
$conn->close();
?>