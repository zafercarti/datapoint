<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: panel.php");
    exit;
}

$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $hata = "Lütfen kullanıcı adı ve şifrenizi girin.";
    } else {
        $stmt = $db->prepare("SELECT id, username, password_hash, role, sube_id FROM crm_users WHERE username = ? AND active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['sube_id'] = $user['sube_id'];
            
            header("Location: panel.php");
            exit;
        } else {
            $hata = "Kullanıcı adı veya şifre hatalı!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point Güvenlik | CRM Giriş</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');

        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            background-color: #0b0f19;
            overflow: hidden; /* Partiküllerin taşmasını engelle */
        }

        /* Hareketli Arka Plan (Canvas) */
        #particle-canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: radial-gradient(circle at center, #1a2238 0%, #0b0f19 100%);
        }

        .login-wrapper {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
            position: relative;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            width: 900px;
            max-width: 95%;
            display: flex;
            flex-direction: row;
            animation: fadeIn 1s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-left {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.85), rgba(13, 110, 253, 0.85));
            padding: 40px;
            width: 50%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
            position: relative;
        }

        .login-left::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('https://images.unsplash.com/photo-1557597774-9d273605dfa9?q=80&w=1969&auto=format&fit=crop') center/cover;
            opacity: 0.2;
            z-index: -1;
            mix-blend-mode: overlay;
        }

        .login-left h1 {
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 15px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .login-left p {
            font-size: 1.1rem;
            font-weight: 300;
            line-height: 1.6;
        }
        
        .tech-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .login-right {
            padding: 50px 40px;
            width: 50%;
            background: rgba(15, 23, 42, 0.6);
        }

        .login-right h3 {
            color: #fff;
            font-weight: 600;
            margin-bottom: 30px;
            letter-spacing: 1px;
        }

        .form-floating {
            margin-bottom: 20px;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            border-radius: 10px;
            transition: 0.3s;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 0 15px rgba(13, 110, 253, 0.5);
            border-color: #0d6efd;
            color: #fff;
        }

        .form-floating label {
            color: rgba(255, 255, 255, 0.7);
        }

        /* Chrome Autofill Rengini Düzeltme */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active{
            -webkit-box-shadow: 0 0 0 30px #1e293b inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        .btn-primary-custom {
            background: linear-gradient(90deg, #0d6efd 0%, #0dcaf0 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            letter-spacing: 1px;
            transition: 0.3s;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.4);
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.6);
            filter: brightness(1.1);
        }

        /* Mobil Uyumluluk */
        @media (max-width: 768px) {
            .glass-card { flex-direction: column; width: 90%; }
            .login-left, .login-right { width: 100%; padding: 30px; }
            .login-left h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>

    <!-- Hareketli Arka Plan -->
    <canvas id="particle-canvas"></canvas>

    <div class="login-wrapper">
        <div class="glass-card">
            
                       <!-- SOL TARAF: Motive Edici Görsel ve Metin -->
            <div class="login-left">
                <i class="fas fa-chart-line tech-icon text-warning"></i>
                <h1>POINT GÜVENLİK</h1>
                <p class="mb-4">İstanbul'un en çok tercih edilen özel güvenlik eğitim kurumuna hoşgeldiniz.<br></p>
                
                <div class="bg-dark bg-opacity-50 p-3 rounded-3 text-start border border-warning border-opacity-25 shadow-sm w-100">
                    <h5 class="text-warning fw-bold mb-2"><i class="fas fa-bullseye me-2"></i> Hedefin Büyük Olsun!</h5>
                    <p class="small mb-0 text-light" style="line-height: 1.5;">
                        Unutma; <b>her aradığın kişi, her attığın mesaj potansiyel bir primdir.</b> 
                        Doğru takip, sabır ve doğru iletişimle kayda çevirdiğin her müşteri, hem kariyerine hem de kazancına değer katar. 
                        <br><br>
                        Bugün kaç kişiye ulaştın? Hadi, telefonu eline al ve <b>fark yarat!</b>
                    </p>
                </div>
            </div>

            <!-- SAĞ TARAF: Giriş Formu -->
            <div class="login-right">
                <h3><i class="fas fa-user-lock me-2"></i>Sisteme Giriş</h3>
                
                <?php if ($hata): ?>
                    <div class="alert alert-danger bg-danger text-white border-0">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($hata) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-floating">
                        <input type="text" name="username" class="form-control" id="floatingInput" placeholder="Kullanıcı Adı" required>
                        <label for="floatingInput"><i class="fas fa-user me-2"></i>Kullanıcı Adı</label>
                    </div>
                    
                    <div class="form-floating">
                        <input type="password" name="password" class="form-control" id="floatingPassword" placeholder="Şifre" required>
                        <label for="floatingPassword"><i class="fas fa-key me-2"></i>Şifre</label>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary-custom text-white">
                            <i class="fas fa-sign-in-alt me-2"></i> GİRİŞ YAP
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-4">
                    <small class="text-muted">© <?= date('Y') ?> Point Güvenlik. Tüm hakları saklıdır.</small>
                </div>
            </div>
            
        </div>
    </div>

    <!-- Partikül Animasyon Scripti -->
    <script>
        const canvas = document.getElementById('particle-canvas');
        const ctx = canvas.getContext('2d');

        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;

        let particlesArray = [];

        class Particle {
            constructor(x, y, directionX, directionY, size, color) {
                this.x = x;
                this.y = y;
                this.directionX = directionX;
                this.directionY = directionY;
                this.size = size;
                this.color = color;
            }
            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2, false);
                ctx.fillStyle = this.color;
                ctx.fill();
            }
            update() {
                if (this.x > canvas.width || this.x < 0) {
                    this.directionX = -this.directionX;
                }
                if (this.y > canvas.height || this.y < 0) {
                    this.directionY = -this.directionY;
                }
                this.x += this.directionX;
                this.y += this.directionY;
                this.draw();
            }
        }

        function init() {
            particlesArray = [];
            let numberOfParticles = (canvas.height * canvas.width) / 10000;
            for (let i = 0; i < numberOfParticles; i++) {
                let size = (Math.random() * 3) + 1;
                let x = (Math.random() * ((innerWidth - size * 2) - (size * 2)) + size * 2);
                let y = (Math.random() * ((innerHeight - size * 2) - (size * 2)) + size * 2);
                let directionX = (Math.random() * 0.4) - 0.2;
                let directionY = (Math.random() * 0.4) - 0.2;
                let color = 'rgba(255, 255, 255, 0.2)'; // Yarı saydam beyaz
                particlesArray.push(new Particle(x, y, directionX, directionY, size, color));
            }
        }

        function animate() {
            requestAnimationFrame(animate);
            ctx.clearRect(0, 0, innerWidth, innerHeight);
            for (let i = 0; i < particlesArray.length; i++) {
                particlesArray[i].update();
                // Birbirine yakın partiküller arasında çizgi çiz
                for (let j = i; j < particlesArray.length; j++) {
                    let distance = ((particlesArray[i].x - particlesArray[j].x) * (particlesArray[i].x - particlesArray[j].x))
                                 + ((particlesArray[i].y - particlesArray[j].y) * (particlesArray[i].y - particlesArray[j].y));
                    if (distance < (canvas.width / 10) * (canvas.height / 10)) {
                        let opacityValue = 1 - (distance / 20000);
                        ctx.strokeStyle = 'rgba(255, 255, 255, ' + opacityValue + ')';
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        ctx.moveTo(particlesArray[i].x, particlesArray[i].y);
                        ctx.lineTo(particlesArray[j].x, particlesArray[j].y);
                        ctx.stroke();
                    }
                }
            }
        }

        init();
        animate();

        window.addEventListener('resize', function() {
            canvas.width = innerWidth;
            canvas.height = innerHeight;
            init();
        });
    </script>
</body>
</html>