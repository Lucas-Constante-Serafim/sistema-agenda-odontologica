document.addEventListener('DOMContentLoaded', function () {
    console.log('Script carregado - Iniciando funcionalidades...');

    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');

    console.log('Elementos encontrados:', { hamburger, navMenu });

    if (hamburger && navMenu) {
        hamburger.addEventListener('click', function () {
            console.log('Hamburger clicado');
            hamburger.classList.toggle('active');
            navMenu.classList.toggle('active');
        });
    }

    initSmoothScroll();

    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (navMenu && navMenu.classList.contains('active')) {
                navMenu.classList.remove('active');
                hamburger.classList.remove('active');
            }
        });
    });

    const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', function (e) {
            if (window.innerWidth <= 768) {
                e.preventDefault();
                const dropdown = this.parentElement;
                dropdown.classList.toggle('active');
            }
        });
    });

    initFAQ();

    const forms = document.querySelectorAll('form:not(#cadastroForm)');
    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            const requiredFields = form.querySelectorAll('[required]');
            let valid = true;

            requiredFields.forEach(field => {
                const isVisible = field.offsetParent !== null &&
                    field.style.display !== 'none' &&
                    field.type !== 'hidden';

                if (isVisible && !field.value.trim()) {
                    valid = false;
                    field.style.borderColor = 'var(--accent-color)';

                    if (valid === false) {
                        field.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                } else {
                    field.style.borderColor = '';
                }
            });

            if (!valid) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios visíveis.');
            }
        });
    });

    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        const today = new Date().toISOString().split('T')[0];
        input.setAttribute('min', today);
    });

    aplicarMascaras();

    validarDatas();

    validarFormularios();

    if (typeof window.indices === 'undefined') {
        window.indices = {
            "carrossel-especialistas": 0
        };
    }

    const indicators = document.querySelectorAll('.carrossel-indicators .indicator');
    indicators.forEach(indicator => {
        indicator.addEventListener('click', function () {
            const index = parseInt(this.getAttribute('data-index'));
            const id = 'carrossel-especialistas';
            window.indices[id] = index;
            const carrossel = document.getElementById(id);
            carrossel.style.transform = `translateX(-${window.indices[id] * 100}%)`;
            updateIndicators(id, window.indices[id]);
        });
    });

    checkSession();

    initNotifications();

    console.log('Todas as funcionalidades carregadas com sucesso!');
});

function initFAQ() {
    console.log('🎯 Inicializando FAQ Accordion...');
    
    const faqQuestions = document.querySelectorAll('.faq-question');
    console.log(`📋 Encontradas ${faqQuestions.length} perguntas FAQ`);

    faqQuestions.forEach((question, index) => {
        console.log(`🔧 Configurando FAQ ${index + 1}:`, question.textContent.trim());
        
        question.addEventListener('click', function() {
            console.log('🎪 FAQ clicada:', this.textContent.trim());
            
            const answer = this.nextElementSibling;
            const isActive = this.classList.contains('active');
            
            console.log('📊 Estado anterior:', isActive ? 'ABERTA' : 'FECHADA');
            console.log('🔍 Elemento resposta:', answer);

            faqQuestions.forEach(q => {
                if (q !== this) {
                    q.classList.remove('active');
                    const otherAnswer = q.nextElementSibling;
                    if (otherAnswer) {
                        otherAnswer.classList.remove('show');
                        console.log('📕 Fechando outra FAQ:', q.textContent.trim());
                    }
                }
            });

            if (!isActive) {
                this.classList.add('active');
                if (answer) {
                    answer.classList.add('show');
                    console.log('✅ FAQ ABERTA com sucesso');
                }
            } else {
                this.classList.remove('active');
                if (answer) {
                    answer.classList.remove('show');
                    console.log('✅ FAQ FECHADA com sucesso');
                }
            }

            console.log('🎯 Estado final:', this.classList.contains('active') ? 'ABERTA' : 'FECHADA');
            console.log('---');
        });
    });

    setTimeout(() => {
        console.log('🎨 Verificando estilos CSS...');
        const firstAnswer = document.querySelector('.faq-answer');
        if (firstAnswer) {
            const styles = window.getComputedStyle(firstAnswer);
            console.log('📐 Estilo max-height:', styles.maxHeight);
            console.log('📐 Estilo display:', styles.display);
            console.log('📐 Estilo overflow:', styles.overflow);
        }
    }, 1000);
}

function initSmoothScroll() {
    document.querySelectorAll('a[href]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            
            console.log('🔗 Link clicado:', href);

            if (!href) return;

            if (!href.includes('#')) {
                console.log('➡️ Navegação normal (sem #)');
                return;
            }

            const anchorId = href.split('#')[1];
            
            if (!anchorId) {
                e.preventDefault();
                return;
            }

            const targetElement = document.getElementById(anchorId);
            
            if (targetElement) {
                console.log('✅ Elemento encontrado! Fazendo scroll para:', anchorId);
                e.preventDefault();
                
                const headerHeight = 80;
                const elementPosition = targetElement.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - headerHeight;

                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                
                closeMobileMenu();
                
                history.pushState(null, null, '#' + anchorId);
            } else {
                console.log('🔄 Elemento não encontrado, navegando normalmente');
            }
        });
    });
}

function closeMobileMenu() {
    const navMenu = document.querySelector('.nav-menu');
    const hamburger = document.querySelector('.hamburger');

    if (navMenu && navMenu.classList.contains('active')) {
        navMenu.classList.remove('active');
        if (hamburger) {
            hamburger.classList.remove('active');
        }
    }
}

function toggleAuthForm() {
    console.log('Toggle auth form chamado');
    const loginForm = document.getElementById('login-form');
    const cadastroForm = document.getElementById('cadastro-form');

    if (loginForm && cadastroForm) {
        if (loginForm.style.display === 'none') {
            loginForm.style.display = 'block';
            cadastroForm.style.display = 'none';
        } else {
            loginForm.style.display = 'none';
            cadastroForm.style.display = 'block';
        }
    }
}

function aplicarMascaras() {
    const cpfInputs = document.querySelectorAll('input[name="cpf"]:not(#cadastroForm input[name="cpf"])');
    cpfInputs.forEach(input => {
        input.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.substring(0, 11);

            if (value.length > 9) {
                value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
            } else if (value.length > 6) {
                value = value.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
            } else if (value.length > 3) {
                value = value.replace(/(\d{3})(\d{1,3})/, '$1.$2');
            }

            e.target.value = value;
        });
    });

    const telefoneInputs = document.querySelectorAll('input[name="telefone"]');
    telefoneInputs.forEach(input => {
        input.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.substring(0, 11);

            if (value.length > 10) {
                value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            } else if (value.length > 6) {
                value = value.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
            } else if (value.length > 2) {
                value = value.replace(/(\d{2})(\d{0,5})/, '($1) $2');
            } else if (value.length > 0) {
                value = value.replace(/(\d{0,2})/, '($1');
            }

            e.target.value = value;
        });
    });
}

function validarDatas() {
    const dataNascInput = document.getElementById('dataNascimento');
    if (dataNascInput) {
        dataNascInput.removeAttribute('max');

        const today = new Date();
        const minDate = new Date(today.getFullYear() - 120, today.getMonth(), today.getDate());
        dataNascInput.setAttribute('max', today.toISOString().split('T')[0]);
        dataNascInput.setAttribute('min', minDate.toISOString().split('T')[0]);
    }

    const dataAgendInput = document.getElementById('data');
    if (dataAgendInput) {
        const today = new Date().toISOString().split('T')[0];
        dataAgendInput.setAttribute('min', today);
    }
}

function validarFormularios() {
    document.querySelectorAll('form:not(#cadastroForm)').forEach(form => {
        form.addEventListener('submit', function (e) {
            const required = form.querySelectorAll('[required]');
            let valid = true;

            required.forEach(field => {
                const isVisible = field.offsetParent !== null &&
                    field.style.display !== 'none' &&
                    field.type !== 'hidden';

                if (isVisible && !field.value.trim()) {
                    valid = false;
                    field.style.borderColor = 'var(--accent-color)';
                }
            });

            if (!valid) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
            }
        });
    });
}

function checkSession() {
    fetch('check_session.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'invalid') {
                window.location.href = 'perfil.php?session=invalid';
            }
        })
        .catch(error => {
            console.log('Erro ao verificar sessão:', error);
        });
}

setInterval(checkSession, 300000);

function moverCarrossel(id, direcao) {
    const carrossel = document.getElementById(id);
    const total = carrossel.children.length;
    window.indices[id] = (window.indices[id] + direcao + total) % total;
    carrossel.style.transform = `translateX(-${window.indices[id] * 100}%)`;
    updateIndicators(id, window.indices[id]);
}

function updateIndicators(id, currentIndex) {
    const indicators = document.querySelectorAll(`#${id} ~ .carrossel-indicators .indicator`);
    indicators.forEach((indicator, index) => {
        if (index === currentIndex) {
            indicator.classList.add('active');
        } else {
            indicator.classList.remove('active');
        }
    });
}

function debugForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.addEventListener('submit', function (e) {
            console.log('Formulário enviado:', formId);
            console.log('Dados:', new FormData(form));
        });
    }
}

function togglePassword(inputId, button) {
    const passwordInput = document.getElementById(inputId);

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        button.textContent = '🔒';
        button.setAttribute('aria-label', 'Ocultar senha');
    } else {
        passwordInput.type = 'password';
        button.textContent = '👁️';
        button.setAttribute('aria-label', 'Mostrar senha');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('keypress', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const inputId = this.getAttribute('onclick').match(/'([^']+)'/)[1];
                togglePassword(inputId, this);
            }
        });
    });
});

function initNotifications() {
    const notificationsBtn = document.getElementById('notificationsBtn');
    const notificationsDropdown = document.getElementById('notificationsDropdown');
    const markAllReadBtn = document.getElementById('markAllRead');
    const notificationsList = document.getElementById('notificationsList');

    console.log('🔔 Iniciando sistema de notificações...');

    if (notificationsBtn && notificationsDropdown) {
        notificationsBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationsDropdown.classList.toggle('show');
            
            console.log('📂 Dropdown de notificações:', notificationsDropdown.classList.contains('show') ? 'aberto' : 'fechado');
            
            if (notificationsDropdown.classList.contains('show')) {
                atualizarNotificacoes();
            }
        });
    } else {
        console.log('❌ Elementos de notificações não encontrados');
    }

    document.addEventListener('click', function(e) {
        if (notificationsDropdown && !notificationsDropdown.contains(e.target) && 
            notificationsBtn && !notificationsBtn.contains(e.target)) {
            notificationsDropdown.classList.remove('show');
        }
    });

    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function() {
            console.log('📝 Marcando todas como lidas...');
            marcarTodasNotificacoesComoLidas();
        });
    }

    if (notificationsList) {
        notificationsList.addEventListener('click', function(e) {
            if (e.target.classList.contains('notification-close')) {
                const idNotificacao = e.target.getAttribute('data-id');
                console.log('🗑️ Fechando notificação:', idNotificacao);
                marcarNotificacaoComoLida(idNotificacao);
            }
        });
    }

    setInterval(atualizarNotificacoes, 30000);
    
    console.log('✅ Sistema de notificações inicializado');
}

function atualizarNotificacoes() {
    console.log('🔄 Atualizando notificações...');
    
    fetch('includes/atualizar_notificacoes.php')
        .then(response => {
            console.log('📡 Resposta do servidor:', response.status);
            if (!response.ok) {
                throw new Error('Erro na resposta do servidor: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('📨 Dados recebidos:', data);
            
            if (data.success) {
                console.log(`🔔 ${data.totalNaoLidas} notificações não lidas`);
                atualizarBadgeNotificacoes(data.totalNaoLidas);
                if (document.getElementById('notificationsDropdown') && document.getElementById('notificationsDropdown').classList.contains('show')) {
                    atualizarListaNotificacoes(data.notificacoes);
                }
            } else {
                console.error('❌ Erro na resposta:', data.message);
            }
        })
        .catch(error => {
            console.error('❌ Erro ao atualizar notificações:', error);
        });
}

function atualizarBadgeNotificacoes(total) {
    const badge = document.querySelector('.notification-badge');
    const notificationsBtn = document.getElementById('notificationsBtn');
    
    console.log(`🎯 Atualizando badge: ${total} notificações`);
    
    if (!notificationsBtn) {
        console.log('❌ Botão de notificações não encontrado');
        return;
    }
    
    if (total > 0) {
        if (!badge) {
            const newBadge = document.createElement('span');
            newBadge.className = 'notification-badge';
            newBadge.textContent = total;
            notificationsBtn.appendChild(newBadge);
            
            notificationsBtn.style.animation = 'pulse 2s infinite';
            console.log('✅ Badge criado');
        } else {
            badge.textContent = total;
            console.log('✅ Badge atualizado');
        }
    } else {
        if (badge) {
            badge.remove();
            notificationsBtn.style.animation = 'none';
            console.log('✅ Badge removido');
        }
    }
}

function atualizarListaNotificacoes(notificacoes) {
    const notificationsList = document.getElementById('notificationsList');
    
    if (!notificationsList) {
        console.log('❌ Lista de notificações não encontrada');
        return;
    }
    
    console.log(`📋 Atualizando lista com ${notificacoes.length} notificações`);
    
    if (notificacoes.length === 0) {
        notificationsList.innerHTML = `
            <div class="notification-empty">
                <i class="fas fa-bell-slash"></i>
                <p>Nenhuma notificação</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    notificacoes.forEach(notificacao => {
        const icon = getNotificationIcon(notificacao.tipo);
        const time = formatNotificationTime(notificacao.data_criacao);
        
        html += `
            <div class="notification-item unread" data-id="${notificacao.idNotificacao}">
                <div class="notification-icon">${icon}</div>
                <div class="notification-content">
                    <div class="notification-title">${escapeHtml(notificacao.titulo)}</div>
                    <div class="notification-message">${escapeHtml(notificacao.mensagem)}</div>
                    <div class="notification-time">${time}</div>
                </div>
                <button class="notification-close" data-id="${notificacao.idNotificacao}">&times;</button>
            </div>
        `;
    });
    
    notificationsList.innerHTML = html;
    console.log('✅ Lista de notificações atualizada');
}

function marcarNotificacaoComoLida(idNotificacao) {
    console.log(`📝 Marcando notificação ${idNotificacao} como lida`);
    
    fetch('includes/marcar_notificacao_lida.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `idNotificacao=${idNotificacao}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notificationItem = document.querySelector(`.notification-item[data-id="${idNotificacao}"]`);
            if (notificationItem) {
                notificationItem.remove();
            }
            
            atualizarNotificacoes();
            console.log('✅ Notificação marcada como lida');
        } else {
            console.error('❌ Erro ao marcar notificação como lida');
        }
    })
    .catch(error => {
        console.error('❌ Erro ao marcar notificação como lida:', error);
    });
}

function marcarTodasNotificacoesComoLidas() {
    console.log('📝 Marcando todas as notificações como lidas');
    
    fetch('includes/marcar_todas_lidas.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            atualizarNotificacoes();
            
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Notificações marcadas como lidas!',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
            }
            console.log('✅ Todas as notificações marcadas como lidas');
        } else {
            console.error('❌ Erro ao marcar todas como lidas');
        }
    })
    .catch(error => {
        console.error('❌ Erro ao marcar todas como lidas:', error);
    });
}

function getNotificationIcon(tipo) {
    switch(tipo) {
        case 'agendamento_status': return '📅';
        case 'novo_agendamento': return '🆕';
        default: return '💡';
    }
}

function formatNotificationTime(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) return 'Agora mesmo';
    if (diffMins < 60) return `Há ${diffMins} min`;
    if (diffHours < 24) return `Há ${diffHours} h`;
    if (diffDays < 7) return `Há ${diffDays} dia(s)`;
    
    return date.toLocaleDateString('pt-BR');
}

function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}