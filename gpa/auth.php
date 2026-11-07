<?php
require_once 'config.php';
if (!empty($_SESSION['user_id'])){
  header('location: dash.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="logstyle.css?v=final_3d_render_v3">
  <title>Login Page</title>
</head>
<body>

  <video autoplay muted loop id="bg-video">
    <source src="./videos/noon.mp4" type="video/mp4">
  </video>

  <div class="top-tag">
    <h1>
      <span>G</span><span>r</span><span>a</span><span>d</span><span>e</span><span>IQ</span>
      <i class="fa-solid fa-user-graduate"></i>
   </h1>
 </div>
 
  <div class="top-tag-side">
   <div class="glass-tag">
     <h4>
       <span> <a href="index.html">Home </a></span>
       <span><a href="https://www.instagram.com/d0minic.capalot?igsh=a3Bqd3dwdXBnbXRu&utm_source=qr"><i class="fa-brands fa-instagram"></i>
       </a></span>
       <span><a href=""><i class="fa-brands fa-tiktok"></i>
       </a></span>
       <span><a href="https://english.nye.hu/"><i class="fa-solid fa-building-columns"></i>
       </a></span>

    </h4>
  </div>
  </div>
	
  <div class="main-container">
    <div class="form-box">

      <div class="form-content login-side">
        <form action="login.php" method="POST">
          <h2>LOGIN</h2>
          <div class="input-check">
            <input type="text" name="username" placeholder="Enter your username" required>
            <i class="fa-solid fa-user"></i>
          </div>
          <div class="input-check">
            <input type="password" name="password" placeholder="Enter your password" required>
            <i class="fa-solid fa-lock"></i>
          </div>
          <div class="remember-forgot">
            <label><input type="checkbox"> Remember me </label>
            <a href="#">Forgot password?</a>
          </div>
          <button type="submit" class="btn">Login</button>
          <div class="register-link">
            <p>Don't have an account? <a href="#" class="to-register">Register</a></p>
          </div>
        </form>
      </div>   

      <div class="form-content register-side">
        <form action="register.php" method="POST">
          <h2>REGISTER</h2>	      
          <div class="input-check">
            <input type="text" name="username" placeholder="Enter your username" required>
            <i class="fa-solid fa-user"></i>
          </div>
          <div class="input-check">
            <input type="email" name="email" placeholder="Enter your email" required>
            <i class="fa-solid fa-envelope"></i>
          </div>
          <div class="input-check">
            <input type="password" name="password" placeholder="Enter your password" required>
            <i class="fa-solid fa-lock"></i>
          </div>
          <button type="submit" class="btn">Register</button>
          <div class="register-link">
            <p>Already have an account? <a href="#" class="to-login">Login</a></p>
          </div>
        </form>
      </div>

    </div>
  </div>
  
  <script>
    const formBox = document.querySelector('.form-box');
    const toRegister = document.querySelector('.to-register');
    const toLogin = document.querySelector('.to-login');

    toRegister.onclick = (e) => { 
      e.preventDefault(); 
      formBox.classList.add('active'); 
    }

    toLogin.onclick = (e) => { 
      e.preventDefault(); 
      formBox.classList.remove('active'); 
    }

// Replace your existing error script at the bottom of auth.php with this
const params = new URLSearchParams(window.location.search);
const error  = params.get('error');
const side   = params.get('side');

// flip to register side if error came from register form
if (side === 'register') {
    formBox.classList.add('active');
}

const messages = {
    invalid : 'Invalid username or password.',
    empty   : 'Please fill in all fields.',
    email   : 'Please enter a valid email address.',
    short   : 'Password must be at least 8 characters.',
    exists  : 'Username or email already taken.',
};

if (error && messages[error]) {
    const div = document.createElement('div');
    div.style.cssText = `
        position:fixed; bottom:30px; left:50%; transform:translateX(-50%);
        background:rgba(248,113,113,0.15); border:1px solid rgba(248,113,113,0.4);
        color:#f87171; font-family:Poppins,sans-serif; font-size:0.8rem;
        padding:10px 22px; border-radius:30px; z-index:999;
        backdrop-filter:blur(10px);
    `;
    div.textContent = messages[error];
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 4000);
}

  window.addEventListener('pageshow', (event) => {
    if(event.persisted){
      location.reload();
    }
  });
  </script>

 </body>
</html>