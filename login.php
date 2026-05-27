<?php
session_start();



$conn=new mysqli("127.0.0.1","root","linnubinnu","miniproject");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_name = isset($_POST['student_name']) ? $conn->real_escape_string($_POST['student_name']) : '';
    $email = isset($_POST['email']) ? $conn->real_escape_string($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? $conn->real_escape_string($_POST['phone']) : '';
    $roll_number = isset($_POST['roll_number']) ? $conn->real_escape_string($_POST['roll_number']) : '';
    $digilocker_id = isset($_POST['digilocker_id']) ? $conn->real_escape_string($_POST['digilocker_id']) : '';
    $password = isset($_POST['password']) ? $conn->real_escape_string($_POST['password']) : '';
    
    // Hash password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if student already exists
    $check = "SELECT * FROM students WHERE email='$email' OR roll_number='$roll_number'";
    $rs = $conn->query($check);
    
    $invalid = false;
    
    if ($rs->num_rows > 0) {
        // Student exists, verify login
        $row = $rs->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['student_name'] = $row['student_name'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['roll_number'] = $row['roll_number'];
            $_SESSION['digilocker_id'] = $row['digilocker_id'];

            // Set remember me cookie if requested
            if (isset($_POST['remember_me'])) {
                $token = bin2hex(random_bytes(32));
                setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/'); // 30 days
                // In a real app, you'd store this token in the database
            }

            header("Location: dashboard.php");
            exit();
        } else {
            $_SESSION['check'] = "*Invalid password";
            $invalid = true;
        }
    } else {
        // New student registration
        if (!empty($digilocker_id)) {
            $insert = "INSERT INTO students (student_name, email, phone, roll_number, digilocker_id, password)
                      VALUES ('$student_name', '$email', '$phone', '$roll_number', '$digilocker_id', '$hashed_password')";

            if ($conn->query($insert) === TRUE) {
                $_SESSION['student_name'] = $student_name;
                $_SESSION['email'] = $email;
                $_SESSION['roll_number'] = $roll_number;
                $_SESSION['digilocker_id'] = $digilocker_id;

                // Set remember me cookie if requested
                if (isset($_POST['remember_me'])) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/'); // 30 days
                    // In a real app, you'd store this token in the database
                }

                header("Location: dashboard.php");
                exit();
            } else {
                $_SESSION['check'] = "*Error in registration: " . $conn->error;
                $invalid = true;
            }
        } else {
            $_SESSION['check'] = "*Please provide DigiLocker ID";
            $invalid = true;
        }
    }
    
    // Don't redirect on errors - display them on the page
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - QUIZ Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
            padding: 40px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #667eea;
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 16px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .digilocker-info {
            background: #f0f4ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .digilocker-info p {
            color: #555;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        
        .digilocker-info a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }
        
        .digilocker-info a:hover {
            text-decoration: underline;
        }
        
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #c33;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .required {
            color: #c33;
        }
        
        .toggle-mode {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            color: #666;
        }
        
        .toggle-mode a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .toggle-mode a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>QUIZ</h1>
            <p>Know your potential</p>
        </div>
        
        <?php
        if (isset($_SESSION['check'])) {
            echo '<div class="error-message">' . $_SESSION['check'] . '</div>';
            unset($_SESSION['check']);
        }
        ?>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <div class="form-group">
                <label for="student_name">Full Name <span class="required">*</span></label>
                <input type="text" id="student_name" name="student_name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number <span class="required">*</span></label>
                <input type="tel" id="phone" name="phone" pattern="[0-9]{10}" placeholder="10-digit mobile number" required>
            </div>
            
            <div class="form-group">
                <label for="roll_number">Roll Number <span class="required">*</span></label>
                <input type="text" id="roll_number" name="roll_number" required>
            </div>
            
            <div class="form-group">
                <label for="digilocker_id">DigiLocker ID <span class="required">*</span></label>
                <input type="text" id="digilocker_id" name="digilocker_id" placeholder="Your DigiLocker username/ID" required>
            </div>
            
            <div class="digilocker-info">
                <p><strong>Don't have a DigiLocker account?</strong></p>
                <p>DigiLocker is a government initiative to store your documents digitally. Create your account now:</p>
                <a href="https://www.digilocker.gov.in/" target="_blank">
                    → Create DigiLocker Account
                </a>
                <p style="margin-top: 10px; font-size: 12px;">
                    <strong>Note:</strong> You'll need your Aadhaar number to create a DigiLocker account.
                </p>
            </div>
            
            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" id="password" name="password" minlength="6" required>
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" id="remember_me" name="remember_me" style="margin: 0;">
                <label for="remember_me" style="margin: 0; font-weight: normal;">Remember me for 30 days</label>
            </div>

            <button type="submit" class="btn-submit">Login / Register</button>
            
            <div class="toggle-mode">
                Already registered? Just enter your email/roll number and password to login.
            </div>
        </form>
        
        <div class="back-link">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>
</body>
</html>