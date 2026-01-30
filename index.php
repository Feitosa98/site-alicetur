<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alicetur Transportes e Turismo</title>
    <!-- Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&family=Playfair+Display:ital,wght@0,700;1,700&display=swap"
        rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="favicon.png">

    <style>
        :root {
            --primary: #0d6efd;
            --dark: #1e293b;
            --gold: #d4af37;
        }

        body {
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        /* Navbar Transparent */
        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
            padding: 0.5rem 0;
            transition: all 0.3s;
        }

        .navbar-brand img {
            max-height: 65px;
            /* Aumento leve para compensar a área transparente */
            width: auto;
            transition: transform 0.3s;
        }

        .navbar-brand:hover img {
            transform: scale(1.05);
        }

        .nav-link {
            font-weight: 500;
            color: var(--dark) !important;
            margin: 0 10px;
            position: relative;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background: var(--gold);
            transition: width 0.3s;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .btn-portal {
            background: linear-gradient(135deg, #0d6efd 0%, #0043a8 100%);
            color: white;
            border-radius: 50px;
            padding: 0.6rem 1.5rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
            transition: transform 0.2s;
        }

        .btn-portal:hover {
            transform: translateY(-2px);
            color: white;
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.4);
        }

        /* Hero Section */
        .hero {
            position: relative;
            height: 90vh;
            background: url('https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?q=80&w=1920&auto=format&fit=crop') no-repeat center center/cover;
            display: flex;
            align-items: center;
            color: white;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to right, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.3));
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            line-height: 1.1;
        }

        .hero p {
            font-size: 1.25rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
            max-width: 600px;
        }

        /* Features */
        .feature-card {
            border: none;
            padding: 2.5rem;
            border-radius: 20px;
            background: white;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            height: 100%;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .icon-box {
            width: 70px;
            height: 70px;
            background: rgba(13, 110, 253, 0.1);
            color: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            margin-bottom: 1.5rem;
        }

        /* Footer */
        footer {
            background: var(--dark);
            color: white;
            padding: 4rem 0 2rem;
        }

        .footer-link {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            display: block;
            margin-bottom: 0.5rem;
        }

        .footer-link:hover {
            color: white;
        }
    </style>
</head>

<body>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="logo_alicetur_v3.png" alt="Alicetur Logo">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="#inicio">Início</a></li>
                    <li class="nav-item"><a class="nav-link" href="#servicos">Serviços</a></li>
                    <li class="nav-item"><a class="nav-link" href="#frota">Frota</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contato">Contato</a></li>
                    <li class="nav-item ms-lg-3">
                        <a href="login.php" class="btn btn-portal">
                            <i class="fas fa-lock me-2"></i> Portal do Cliente
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="inicio" class="hero">
        <div class="hero-overlay"></div>
        <div class="container hero-content">
            <div class="col-lg-8 animate__animated animate__fadeInLeft">
                <h1>Sua viagem começa<br>com <span style="color: var(--gold);">Excelência</span>.</h1>
                <p>Especialistas em transporte executivo, turismo e fretamento contínuo. Conforto, segurança e
                    pontualidade para você e sua equipe.</p>
                <div class="d-flex gap-3">
                    <a href="https://wa.me/5592999999999" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold">
                        <i class="fab fa-whatsapp me-2"></i> Solicitar Cotação
                    </a>
                    <a href="#servicos" class="btn btn-outline-light btn-lg rounded-pill px-5 fw-bold">
                        Saiba Mais
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Services -->
    <section id="servicos" class="py-5" style="background: #f8f9fa;">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h6 class="text-primary fw-bold text-uppercase ls-2">O que fazemos</h6>
                <h2 class="display-5 fw-bold">Nossos Serviços</h2>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-box"><i class="fas fa-building"></i></div>
                        <h3>Fretamento Contínuo</h3>
                        <p class="text-muted">Transporte seguro e pontual para colaboradores de empresas e indústrias,
                            com rotas otimizadas.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-box"><i class="fas fa-plane-departure"></i></div>
                        <h3>Turismo & Receptivo</h3>
                        <p class="text-muted">Translados para aeroportos, city tours e viagens intermunicipais com
                            conforto classe A.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="icon-box"><i class="fas fa-calendar-check"></i></div>
                        <h3>Eventos Corporativos</h3>
                        <p class="text-muted">Logística completa para congressos, feiras e eventos, com coordenação
                            dedicada.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Fleet Preview -->
    <section id="frota" class="py-5">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <img src="https://images.unsplash.com/photo-1570125909232-eb263c188f7e?q=80&w=800&auto=format&fit=crop"
                        class="img-fluid rounded-4 shadow-lg mb-4 mb-lg-0" alt="Ônibus Moderno">
                </div>
                <div class="col-lg-6 ps-lg-5">
                    <h6 class="text-primary fw-bold text-uppercase">Nossa Frota</h6>
                    <h2 class="display-5 fw-bold mb-4">Tecnologia e Segurança</h2>
                    <p class="lead text-muted mb-4">Dispomos de uma frota moderna, composta por ônibus, micro-ônibus e
                        vans executivas, equipados com:</p>
                    <ul class="list-unstyled">
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-success me-3 fs-5"></i> Ar-condicionado e Poltronas Soft
                        </li>
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-success me-3 fs-5"></i> Monitoramento via Satélite (GPS)
                        </li>
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-success me-3 fs-5"></i> Manutenção Preventiva Rigorosa
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Sustainability Section -->
    <!-- Sustainability Section -->
    <section id="sustentabilidade" class="py-5 bg-light">
        <div class="container py-5">
            <div class="row align-items-center flex-row-reverse">
                <div class="col-lg-6 mb-4 mb-lg-0 animate__animated animate__fadeInRight">
                    <img src="sustentabilidade.png" class="img-fluid rounded-4 shadow-lg" alt="Natureza e Estrada">
                </div>
                <div class="col-lg-6 pe-lg-5">
                    <h6 class="text-success fw-bold text-uppercase ls-2">Compromisso Ambiental</h6>
                    <h2 class="display-5 fw-bold mb-4">Rodando por um futuro <span
                            class="text-success">Sustentável</span></h2>
                    <p class="lead text-muted mb-4">Na Alicetur, entendemos que nossa responsabilidade vai além do
                        asfalto. Adotamos práticas rigorosas para minimizar nosso impacto no meio ambiente.</p>

                    <div class="d-flex gap-4">
                        <div class="d-flex flex-column align-items-center text-center">
                            <div class="display-6 text-success mb-2"><i class="fas fa-leaf"></i></div>
                            <h6 class="fw-bold">Manutenção Verde</h6>
                            <small class="text-muted">Descarte ecológico.</small>
                        </div>
                        <div class="d-flex flex-column align-items-center text-center">
                            <div class="display-6 text-success mb-2"><i class="fas fa-tachometer-alt"></i></div>
                            <h6 class="fw-bold">Menor Emissão</h6>
                            <small class="text-muted">Frota eficiente.</small>
                        </div>
                        <div class="d-flex flex-column align-items-center text-center">
                            <div class="display-6 text-success mb-2"><i class="fas fa-water"></i></div>
                            <h6 class="fw-bold">Reuso de Água</h6>
                            <small class="text-muted">Lavagem consciente.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section id="localizacao" class="py-5" style="background: white;">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-5 mb-4 mb-lg-0">
                    <h6 class="text-primary fw-bold text-uppercase ls-2">Onde Estamos</h6>
                    <h2 class="display-5 fw-bold mb-4">Visite nossa Sede</h2>
                    <p class="lead text-muted mb-4">Estamos estrategicamente localizados para atender toda a região de
                        Manaus com agilidade.</p>

                    <div class="d-flex align-items-center mb-3">
                        <div class="icon-box bg-light text-primary rounded-circle me-3"
                            style="width:50px; height:50px; font-size:1.2rem;">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">Endereço</h6>
                            <p class="text-muted mb-0 small">Rua Principal, 123 - Manaus, AM</p>
                        </div>
                    </div>

                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-light text-primary rounded-circle me-3"
                            style="width:50px; height:50px; font-size:1.2rem;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">Horário de Atendimento</h6>
                            <p class="text-muted mb-0 small">Seg - Sex: 08h às 18h</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="ratio ratio-16x9 shadow-lg rounded-4 overflow-hidden">
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d4726.137439783509!2d-59.927982024298686!3d-3.0209123399839464!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x926c1bda80a69049%3A0xf52c2c6c46c5aefd!2sAlicetur%20Transporte%20e%20Turismo!5e1!3m2!1spt-BR!2sbr!4v1769803364749!5m2!1spt-BR!2sbr"
                            width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contato">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <div class="mb-4">
                        <img src="logo_alicetur_v3.png" alt="Alicetur" class="img-fluid rounded bg-white p-2" style="max-height: 70px;">
                    </div>
                    <p class="text-white-50">Transportando sonhos e conectando destinos com a segurança que você merece.
                    </p>
                </div>
                <div class="col-lg-4">
                    <h5 class="text-white mb-4">Contato</h5>
                    <p class="mb-2"><i class="fas fa-map-marker-alt me-2"></i> Manaus, AM</p>
                    <p class="mb-2"><i class="fas fa-phone me-2"></i> (92) 99123-4567</p>
                    <p class="mb-2"><i class="fas fa-envelope me-2"></i> contato@alicetur.com.br</p>
                </div>
                <div class="col-lg-4">
                    <h5 class="text-white mb-4">Acesso Rápido</h5>
                    <a href="login.php" class="btn btn-outline-light w-100 mb-2">Área do Cliente</a>
                    <a href="login.php" class="btn btn-outline-light w-100 mb-3">Área do Colaborador</a>
                    <a href="politica_privacidade.php" class="text-white-50 text-decoration-none small"><i
                            class="fas fa-shield-alt me-1"></i> Política de Privacidade (LGPD)</a>
                </div>
            </div>
            <div class="border-top border-secondary mt-5 pt-4 text-center text-white-50">
                <p>&copy; 2026 Alicetur Transportes. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>