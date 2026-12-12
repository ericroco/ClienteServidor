# Quickstart: verificar la spec 003

1. Levantar los nodos: `docker compose -f docker-compose.dos-nodos.yml up -d --build`.
2. Abrir <http://localhost:8081>: el menú tiene Miembros, Clases, Pagos, Casilleros y Asignaciones,
   y el pie dice «Nodo servidor: 172.28.0.20 · Petición recibida desde: 172.28.0.10».
3. Asignar un casillero disponible desde **Asignaciones**: aparece «Casillero asignado» y en
   **Casilleros** queda ocupado.
4. Seguir las cinco evidencias de [`docs/DOS_NODOS.md`](../../docs/DOS_NODOS.md#evidencias-para-mostrar):
   IPs, pie, cabecera `X-Nodo-Cliente`, log del servidor con `172.28.0.10` y la base que solo
   alcanza el servidor.
5. Comprobar que el entorno de desarrollo sigue igual: <http://localhost:8080> funciona y su pie no
   muestra IPs.
6. Apagar: `docker compose -f docker-compose.dos-nodos.yml down -v`.

Resultado de la verificación del 2026-12-12: los seis pasos dieron lo esperado en PowerShell y en
Git Bash.
