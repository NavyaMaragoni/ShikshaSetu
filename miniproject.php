<?php
session_start();

$conn=new mysqli("127.0.0.1","root","linnubinnu","miniproject");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_name = $conn->real_escape_string($_POST['student_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $roll_number = $conn->real_escape_string($_POST['roll_number']);
    $digilocker_id = $conn->real_escape_string($_POST['digilocker_id']);
    $password = $conn->real_escape_string($_POST['password']);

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

    if ($invalid) {
        session_write_close();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ShikshaSetu - Your Path to Success</title>
  <style>
    /* Base styling preserved from ShikshaSetu */
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      min-height: 100vh;
      margin: 0;
      padding: 0;
    }
    .header {
      background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
      color: white;
      padding: 1rem 0;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .header-content {
      max-width: 1200px;
      margin: 0 auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 2rem;
    }
    .logo-section {
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    .logo {
      width: 60px;
      height: 60px;
      background: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      color: #1e3c72;
      font-weight: bold;
    }
    .logo-text h1 {
      font-size: 1.8rem;
      margin-bottom: 0.2rem;
      color: white;
    }
    .tagline {
      font-size: 0.9rem;
      opacity: 0.9;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #d6dffd;
    }
    .header-actions a {
      padding: 0.5rem 1rem;
      border: 2px solid white;
      background: transparent;
      color: white;
      border-radius: 5px;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      font-size: 0.9rem;
      margin-left: 0.8rem;
    }
    .header-actions a:hover {
      background: white;
      color: #1e3c72;
    }

    main {
      max-width: 1200px;
      margin: 2rem auto;
      padding: 0 2rem;
    }
    .hero-section {
      text-align: center;
      background: white;
      border-radius: 10px;
      padding: 2rem;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      margin-bottom: 2rem;
    }
    .hero-title {
      font-size: 2.5rem;
      color: #1e3c72;
      margin-bottom: 1rem;
    }
    .hero-description {
      font-size: 1.1rem;
      color: #666;
      max-width: 800px;
      margin: 0 auto 2rem auto;
      line-height: 1.6;
    }

    /* Login form container styling */
    .login-container {
      background: white;
      max-width: 500px;
      margin: 2rem auto;
      padding: 40px;
      border-radius: 20px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    }

    .login-container h1 {
      color: #667eea;
      font-size: 32px;
      margin-bottom: 10px;
      text-align: center;
    }
    .login-container p {
      color:#666;
      font-size: 16px;
      text-align: center;
      margin-bottom: 30px;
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
      color: #555;
      font-size: 13px;
      line-height: 1.6;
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
      text-align: center;
    }

  </style>
</head>
<body>
  <header class="header">
    <div class="header-content">
      <div class="logo-section">
        <div class="logo">🎓</div>
        <div class="logo-text">
          <h1>ShikshaSetu</h1>
          <p class="tagline">Your Path to Success</p>
        </div>
      </div>
      <div class="header-actions">
        <a href="#login" onclick="document.getElementById('login-form').scrollIntoView({behavior:'smooth'});" class="login-btn">Login / Register</a>
      </div>
    </div>
  </header>

  <!-- Main Intro Section -->
  <main>
    <section class="hero-section">
      <h1 class="hero-title">Welcome to ShikshaSetu</h1>
      <p class="hero-description">
        Your comprehensive platform for personalized career guidance, educational resources, and skill development. Navigate your educational journey with AI-powered recommendations, expert guidance, and industry insights.
      </p>
    </section>
    
    <!-- Login / Registration Form -->
    <section class="login-container" id="login-form">
      <h1>QUIZ</h1>
      <p>Know your potential</p>

      <?php
      if (isset($_SESSION['check'])) {
          echo '<div class="error-message">' . htmlspecialchars($_SESSION['check']) . '</div>';
          unset($_SESSION['check']);
      }
      ?>

      <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
        <div class="form-group">
          <label for="student_name">Full Name <span>*</span></label>
          <input type="text" id="student_name" name="student_name" required />
        </div>

        <div class="form-group">
          <label for="email">Email Address <span>*</span></label>
          <input type="email" id="email" name="email" required />
        </div>

        <div class="form-group">
          <label for="phone">Phone Number <span>*</span></label>
          <input type="tel" id="phone" name="phone" pattern="[0-9]{10}" placeholder="10-digit mobile number" required />
        </div>

        <div class="form-group">
          <label for="roll_number">Roll Number <span>*</span></label>
          <input type="text" id="roll_number" name="roll_number" required />
        </div>

        <div class="form-group">
          <label for="digilocker_id">DigiLocker ID <span>*</span></label>
          <input type="text" id="digilocker_id" name="digilocker_id" placeholder="Your DigiLocker username/ID" required />
        </div>

        <div class="digilocker-info">
          <p><strong>Don't have a DigiLocker account?</strong></p>
          <p>DigiLocker is a government initiative to store your documents digitally. Create your account now:</p>
          <a href="https://www.digilocker.gov.in/" target="_blank" rel="noopener noreferrer">
            → Create DigiLocker Account
          </a>
          <p style="margin-top: 10px; font-size: 12px;">
            <strong>Note:</strong> You'll need your Aadhaar number to create a DigiLocker account.
          </p>
        </div>

        <div class="form-group">
          <label for="password">Password <span>*</span></label>
          <input type="password" id="password" name="password" minlength="6" required />
        </div>

        <button type="submit" class="btn-submit">Login / Register</button>
      </form>
    </section>
  </main>
</body>
</html>
