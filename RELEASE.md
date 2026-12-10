# Publicar una actualización de OrderHub

1. Actualiza la versión en `orderhub.php` (header `Version` y constante `ORDERHUB_VERSION`) y el changelog en `readme.txt`.
2. Haz commit y sube la rama `main`.
3. Crea y sube una etiqueta con exactamente la misma versión, con una `v` delante:

```bash
git tag v1.6.4
git push origin v1.6.4
```

GitHub Actions creará la release y adjuntará `orderhub.zip` con la carpeta raíz `orderhub/` que necesita el actualizador. No uses el ZIP «Source code» de GitHub.

WordPress puede tardar hasta 12 horas en volver a consultar GitHub (caché del actualizador). En Escritorio → Actualizaciones puedes comprobarlo manualmente.
