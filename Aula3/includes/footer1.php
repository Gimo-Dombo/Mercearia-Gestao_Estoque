<footer class="footer mt-auto py-3 bg-dark text-white">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <h5><i class="bi bi-shop"></i> Mercearia Xhalunga Inc</h5>
                <p>Desde 2023 oferecendo os melhores produtos para você e sua família.</p>
            </div>
            <div class="col-md-4">
                <h5><i class="bi bi-clock"></i> Horário de Funcionamento</h5>
                <p>Segunda a Sexta: 7h às 19h</p>
                <p>Sábado: 7h às 13h</p>
                <p>Domingo: Fechado</p>
            </div>
            <div class="col-md-4">
                <h5><i class="bi bi-telephone"></i> Contato</h5>
                <p><i class="bi bi-whatsapp"></i> (11) 99999-9999</p>
                <p><i class="bi bi-envelope"></i> contato@merceariadoseuze.com</p>
                <p><i class="bi bi-geo-alt"></i> Bairro de Muhalaze, 123 - Centro</p>
            </div>
        </div>
        <hr>
        <div class="text-center">
            <p class="mb-0">&copy; <?= date('Y') ?> Mercearia Xhalunga Inc. Todos os direitos reservados.</p>
        </div>
    </div>
</footer>

<!-- Modal de Notificações -->
<div class="modal-overlay" id="notificationsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-bell"></i> Notificações</h5>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <div class="alert alert-info">
                <strong>Novo pedido recebido</strong>
                <p>Pedido #1234 acabou de ser registrado.</p>
                <small class="text-muted">Há 5 minutos</small>
            </div>
            <div class="alert alert-warning">
                <strong>Estoque baixo</strong>
                <p>O produto Arroz Integral está com estoque baixo.</p>
                <small class="text-muted">Hoje às 10:30</small>
            </div>
            <div class="alert alert-success">
                <strong>Promoção ativa</strong>
                <p>A promoção de Carnes está gerando bons resultados.</p>
                <small class="text-muted">Ontem às 15:45</small>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="js/interactive.js"></script>