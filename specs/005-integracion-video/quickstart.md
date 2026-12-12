# Quickstart: verificar la spec 005

1. En <http://localhost:8080/index.php?controller=locker&action=index>, los casilleros disponibles
   tienen «Asignar» y todos tienen «Historial»; A-02 (ocupado) y B-02 (en mantenimiento) no tienen
   «Asignar».
2. «Asignar» en A-01 abre el formulario con A-01 elegido.
3. «Historial» en A-02 muestra la asignación activa de Juan Pérez.
4. `bash tests/e2e/recorrido_casilleros.sh http://localhost:8080` termina con «29 correctas, 0 fallidas».
5. Con los dos nodos encendidos, `bash tests/e2e/recorrido_casilleros.sh http://localhost:8081`
   termina igual y muestra las IPs del pie.
6. Seguir el README desde «Levantar» hasta «Desplegar».
7. Leer `docs/GUION_VIDEO.md` en voz alta con el cronómetro: menos de 5 minutos.

Resultado de la verificación del 2026-12-12: los pasos 1 a 6 dieron lo esperado. El paso 7 queda
para el ensayo de la grabación.
