<?php
// Formulario de incidencia compartido por "nueva" y "editar".
// Necesita: $accion (proceso al que se envía), $datos, $etiquetasMarcadas, $erroresForm, $categorias, $etiquetas, $textoBoton
?>
<form id="formIncidencia" class="tarjeta formulario" action="<?= escapar($accion) ?>" method="post" enctype="multipart/form-data" novalidate>
    <?php if (isset($datos['id'])): ?>
        <input type="hidden" name="id" value="<?= escapar($datos['id']) ?>">
    <?php endif; ?>

    <div class="campo">
        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" maxlength="100" value="<?= escapar($datos['titulo']) ?>"
               placeholder="Ej.: No puedo acceder al correo desde el móvil"
               class="<?= in_array('titulo', $erroresForm) ? 'invalido' : '' ?>">
        <span class="error" id="errorTitulo"><?= in_array('titulo', $erroresForm) ? 'El título debe tener entre 5 y 100 caracteres.' : '' ?></span>
    </div>

    <div class="campo">
        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="6" maxlength="2000"
                  placeholder="Qué pasa, desde cuándo y qué has probado ya"
                  class="<?= in_array('descripcion', $erroresForm) ? 'invalido' : '' ?>"><?= escapar($datos['descripcion']) ?></textarea>
        <span class="ayuda"><span id="contador">0</span> / 2000 caracteres</span>
        <span class="error" id="errorDescripcion"><?= in_array('descripcion', $erroresForm) ? 'La descripción debe tener entre 10 y 2000 caracteres.' : '' ?></span>
    </div>

    <div class="fila-campos">
        <div class="campo">
            <label for="categoria">Categoría</label>
            <select id="categoria" name="categoria" class="<?= in_array('categoria', $erroresForm) ? 'invalido' : '' ?>">
                <option value="">- Selecciona una categoría -</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= escapar($cat['id']) ?>" <?= $datos['id_categoria'] == $cat['id'] ? 'selected' : '' ?>><?= escapar($cat['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="error" id="errorCategoria"><?= in_array('categoria', $erroresForm) ? 'Elige una categoría.' : '' ?></span>
        </div>

        <fieldset class="campo">
            <legend>Prioridad</legend>
            <div class="opciones-prioridad">
                <?php foreach (PRIORIDADES as $clave => $texto): ?>
                    <label class="opcion-prioridad prioridad-<?= $clave ?>">
                        <input type="radio" name="prioridad" value="<?= $clave ?>" <?= $datos['prioridad'] === $clave ? 'checked' : '' ?>>
                        <span><?= escapar($texto) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <span class="error" id="errorPrioridad"><?= in_array('prioridad', $erroresForm) ? 'Elige una prioridad.' : '' ?></span>
        </fieldset>
    </div>

    <fieldset class="campo">
        <legend>Etiquetas <span class="ayuda">(opcional)</span></legend>
        <div class="opciones-etiquetas">
            <?php foreach ($etiquetas as $et): ?>
                <label class="opcion-etiqueta">
                    <input type="checkbox" name="etiquetas[]" value="<?= escapar($et['id']) ?>" <?= in_array($et['id'], $etiquetasMarcadas) ? 'checked' : '' ?>>
                    <span><?= escapar($et['nombre']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <div class="campo">
        <label for="captura">Captura de pantalla <span class="ayuda">(opcional · JPG o PNG, máx. 2 MB)</span></label>
        <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
        <input type="file" id="captura" name="captura" accept=".jpg,.jpeg,.png">
        <span class="error" id="errorCaptura"><?= in_array('captura', $erroresForm) ? 'La captura debe ser una imagen JPG o PNG de 2 MB como máximo.' : '' ?></span>
        <img id="vistaPrevia" class="vista-previa oculto" alt="Vista previa de la captura">
        <?php if (!empty($datos['captura'])): ?>
            <p class="ayuda">Ya hay una captura guardada. Si subes otra, se sustituye.</p>
        <?php endif; ?>
    </div>

    <div class="acciones-form">
        <a class="boton boton-fantasma" href="<?= isset($datos['id']) ? 'ver.php?id=' . urlencode($datos['id']) : 'incidencias.php' ?>">Cancelar</a>
        <button type="submit" class="boton boton-primario"><?= escapar($textoBoton) ?></button>
    </div>
</form>
<script src="../js/validar_incidencia.js" defer></script>
