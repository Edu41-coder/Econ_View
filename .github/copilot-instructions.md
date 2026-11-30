Quiero crear una aplicacion web basada en PHP y python , orientada a la investigacion en economia y que va a 
poder buscar y recuperar datos economicos de internet.Tambien se podran subir datos manualmente en formatos 
.csv , sql  y otros pertinentes.
Se podra filtrar la busqueda a traves de filtros del tipo: formato de los datos, pais y año
Luego una vez los datos recuperados se procedera de manera automatica a la limpieza y procesado de esos datos
(gestiuon de nan y doblones) en los que a traves de ventanas de dialogo se propondra al utilizador las diferentes opciones 
que hacer con los nan y los doblones y la supresion o guardar las columnas con mas de 'x' nan.
Una vez finalizado la limpieza se procedera a la visualizacion automatica de esos datos con bibliotecas de python (seaborn y matplotlib entre otras)
La arquitectura PHP seguira un modelo MVC simple:
carpetas em la raiz
1. app: que contendra carpetas:
Controllers (con AdminController.php,AuthController.php y HomeController.php entre otros),
Core(que tendra archivos Auth.php,Autoloader.php,Config.php,Controller.php,Database.php,
Flash.php,Model.php,Request.php,Response.php,Router.php y Security.php)
Models que contendra los modelos necesarios (importante User Y Role)
y Views con carpetas :admin,auth,home(con dashboard.php), layouts (main.php) y partials (breadcrumb.php,flash.php,navbar.php
y pagination.php)
2.config (con database.php y app.php)
3.public
que contendra assets que a su vez tendra css con app.css y js (con chart-counters.js,datatable-pagination.js
y datatable.js) + .htaccess y index.php


A nivel usuarios
como roles habra un rol de admin que tendra las operaciones CRUD sobre los otros usuarios normales 
(investigadores)

Antes de comenzar verifica que esta estrucutura es segura y compatible con la utilizacion de un 
archivo .env


si si propon un plan de accion por etapas para dessarollarla y dejame validarlo antes de empezar
si tienes alguna pregunta en relacion a todo lo anterior formulamela antes de 
comenzar a escribir el codigo 

