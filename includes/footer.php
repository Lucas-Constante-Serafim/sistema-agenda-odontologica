</main>
<footer class="footer">
    <div class="footer-container">
        <div class="footer-section">
            <h3>Contato</h3>
            <p>(11) 9999-9999</p>
            <p>contato@ortholuxe.com</p>
            <p>Criciúma, SC</p>
        </div>
        <div class="footer-section">
            <h3>Horário</h3>
            <p>Segunda a Sexta: 8h-18h</p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2025 OrthoLuxe. Todos os direitos reservados.</p>
    </div>
</footer>

<script src="assets/js/script.js"></script>

<style>
    html, body {
        height: 100%;
        margin: 0;
        padding: 0;
    }

    body {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        padding-top: 0;
    }

    main {
        flex: 1;
        width: 100%;
        padding-bottom: 2rem;
        margin-top: 70px;
    }

    .footer {
        margin-top: auto;
        background: linear-gradient(135deg, var(--primary-dark) 0%, #2c3e50 100%);
        color: var(--white);
        padding: 3rem 0 1.5rem;
    }

    @media (max-width: 768px) {
        main {
            margin-top: 60px;
        }
        
        .footer {
            padding: 2rem 0 1rem;
        }
    }
</style>
</body>
</html>