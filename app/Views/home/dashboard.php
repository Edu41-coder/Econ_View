<?php

use App\Core\Auth;

?>
<section class="hero">
    <p class="eyebrow">Investigación económica de Bolivia</p>
    <h1>Panel de investigación</h1>
    <?php if (!Auth::check()): ?>
        <p>
            La base MVC segura y el control de acceso están listos. Inicia sesión
            para gestionar los datos de investigación.
        </p>
    <?php endif; ?>
</section>

<section class="row g-3" aria-label="Resumen">
    <div class="col-12 col-sm-6 col-lg-4">
        <article class="card">
            <span class="metric" data-count="0">0</span>
            <h2>Conjuntos de datos</h2>
        </article>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
        <article class="card">
            <span class="metric" data-count="0">0</span>
            <h2>Proyectos</h2>
        </article>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
        <article class="card">
            <span class="metric" data-count="7">0</span>
            <h2>Fuentes planificadas</h2>
        </article>
    </div>
</section>

