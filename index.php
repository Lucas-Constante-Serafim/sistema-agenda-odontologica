<?php
include_once 'includes/header.php';
include_once 'includes/functions.php';

$dentistas = getAllDentistas();
$procedimentos = getAllProcedimentos();
?>

<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<section id="home" class="hero">
    <div class="container">
        <h1>ORTHOLUXE</h1>
        <p>Cuidando do seu sorriso com excelência e tecnologia</p>

        <?php if (isLoggedIn()): ?>
            <?php if (isPaciente() || isAdmin()): ?>
                <a href="agendar.php" class="btn">Agendar Consulta</a>
            <?php elseif (isDentista()): ?>
                <a href="perfil.php" class="btn">Meu Perfil</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="perfil.php" class="btn">Agendar Consulta</a>
        <?php endif; ?>
    </div>
</section>

<?php if (isLoggedIn() && isset($_GET['login']) && $_GET['login'] === 'success'): ?>
    <div class="container">
        <div class="alert alert-success" style="margin: 2rem auto; max-width: 600px;">
            <h3>👋 Bem-vindo de volta, <?php echo htmlspecialchars($_SESSION['nome']); ?>!</h3>
            <p>Login realizado com sucesso. O que você gostaria de fazer?</p>
            <div style="margin-top: 1rem;">
                <?php if (isPaciente() || isAdmin()): ?>
                    <a href="agendar.php" class="btn">Agendar Consulta</a>
                <?php endif; ?>
                <?php if (isAdmin()): ?>
                    <a href="admin/painel.php" class="btn btn-admin">Painel Admin</a>
                <?php endif; ?>
                <a href="perfil.php" class="btn btn-secondary">Meu Perfil</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<section id="sobre" class="section">
    <div class="container">
        <h2 class="section-title">SOBRE NÓS</h2>
        <div class="sobre-container">
            <div class="sobre-content">
                <div class="sobre-texto">
                    <h3>Excelência em Odontologia</h3>
                    <p>Na OrthoLuxe, você pode receber o melhor tratamento odontológico com profissionais qualificados que garantem sua satisfação. Nossa equipe está sempre atualizada com as mais modernas técnicas e procedimentos.</p>
                    <p>Para oferecer um atendimento de excelência, todos os nossos profissionais participam constantemente de cursos e especializações, trabalhando há anos com dedicação para proporcionar os melhores resultados.</p>
                </div>
                <div class="sobre-estatisticas">
                    <div class="estatistica">
                        <span class="numero">+100</span>
                        <span class="rotulo">Pacientes Satisfeitos</span>
                    </div>
                    <div class="estatistica">
                        <span class="numero">+10</span>
                        <span class="rotulo">Proficionais Envolvidos</span>
                    </div>
                    <div class="estatistica">
                        <span class="numero">100%</span>
                        <span class="rotulo">Equipe Especializada</span>
                    </div>
                </div>
            </div>
            <div class="sobre-imagem">
                <div class="imagem-container">
                    <img src="assets/img/clinica-sobre.png" alt="Clínica OrthoLuxe">
                    <div class="imagem-overlay">
                        <div class="overlay-content">
                            <h4>A melhor equipe</h4>
                            <p>Dentistas especializados prontos para atender ás suas necessidades!</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="especialistas" class="section" style="background: var(--light-bg);">
    <div class="container">
        <h2 class="section-title">NOSSOS ESPECIALISTAS</h2>

        <div class="carrossel-especialistas">
            <div class="carrossel-container" id="carrossel-especialistas">
                <?php if (!empty($dentistas)): ?>
                    <?php foreach ($dentistas as $dentista): ?>
                        <div class="carrossel-card">
                            <div class="carrossel-card">
                                <div class="dentista-imagem">
                                    <?php if (!empty($dentista['fotoPerfil'])): ?>
                                        <img src="assets/uploads/<?php echo htmlspecialchars($dentista['fotoPerfil']); ?>"
                                            alt="Dr(a). <?php echo htmlspecialchars($dentista['nome']); ?>">
                                    <?php else: ?>
                                        <img src="assets/img/dentista-default.png" alt="Dr(a). <?php echo htmlspecialchars($dentista['nome']); ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="dentista-info">
                                    <h3>Dr(a). <?php echo htmlspecialchars($dentista['nome']); ?></h3>
                                    <p class="cro">CRO: <?php echo htmlspecialchars($dentista['cro']); ?>/<?php echo htmlspecialchars($dentista['uf']); ?></p>
                                    <?php if (!empty($dentista['especialidades'])): ?>
                                        <p class="especialidade"><?php echo htmlspecialchars($dentista['especialidades']); ?></p>
                                    <?php endif; ?>
                                    <p class="descricao">Especialista dedicado a proporcionar os melhores tratamentos odontológicos com tecnologia de ponta e atendimento humanizado.</p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="carrossel-card">
                        <div class="dentista-info" style="text-align: center; padding: 3rem;">
                            <div class="dentista-imagem">
                                <img src="assets/img/dentista-default.png" alt="Nenhum dentista cadastrado">
                            </div>
                            <h3>Nenhum Dentista Cadastrado</h3>
                            <p class="descricao" style="color: var(--text-light); margin: 1rem 0;">
                                No momento não há dentistas disponíveis para exibição.
                            </p>
                            <?php if (isAdmin()): ?>
                                <a href="admin/cadastrar_usuario.php" class="btn" style="margin-top: 1rem;">
                                    Cadastrar Dentista
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <button class="carrossel-arrow left" onclick="moverCarrossel('carrossel-especialistas', -1)">&#8249;</button>
            <button class="carrossel-arrow right" onclick="moverCarrossel('carrossel-especialistas', 1)">&#8250;</button>

            <div class="carrossel-indicators">
                <?php if (!empty($dentistas)): ?>
                    <?php for ($i = 0; $i < count($dentistas); $i++): ?>
                        <span class="indicator <?php echo $i === 0 ? 'active' : ''; ?>" data-index="<?php echo $i; ?>"></span>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section id="tratamentos" class="section">
    <div class="container">
        <h2 class="section-title">TRATAMENTOS</h2>
        <div class="card-grid">
            <?php if (!empty($procedimentos)): ?>
                <?php foreach ($procedimentos as $procedimento): ?>
                    <div class="card">
                        <h3><?php echo htmlspecialchars($procedimento['nome']); ?></h3>
                        <p><?php echo htmlspecialchars($procedimento['descricao']); ?></p>
                        <p><strong>Preço:</strong> R$ <?php echo number_format($procedimento['preco'], 2, ',', '.'); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card">
                    <p>Nenhum procedimento cadastrado no momento.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="contato" class="section" style="background: var(--light-bg);">
    <div class="container">
        <h2 class="section-title">PERGUNTAS FREQUENTES</h2>
        <div class="card">
            <div class="faq-item">
                <div class="faq-question">Como agendar uma consulta?</div>
                <div class="faq-answer">
                    <p>Você pode agendar pelo site, na aba "Perfil", ou clicando em "Agendar Consulta" no cabeçalho!</p>
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">É necessário agendar consulta com antecedência?</div>
                <div class="faq-answer">
                    <p>É recomendado que você agende uma consulta com pelo menos 5 dias de antecedência, para que ela possa
                        ser analisada e então confirmada ou reagendada!
                    </p>
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">Qual o horário de funcionamento?</div>
                <div class="faq-answer">
                    <p>Segunda a sexta das 8h às 18h.</p>
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">Tem estacionamento?</div>
                <div class="faq-answer">
                    <p>Sim, oferecemos estacionamento gratuito para nossos pacientes!</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include_once 'includes/footer.php'; ?>

</html>