# Guía: generar y administrar inmuebles

Pantalla: **Admin → Cliente → Configuración** (`/admin/clientes/{id}/config`).

Sirve para cargar las unidades de un conjunto (apartamentos o casas). Abajo, las recetas por tipo de edificio.

## Las tarjetas de un vistazo

| Tarjeta | Para qué |
|---|---|
| **Tipo de conjunto** | Marca si el conjunto es de apartamentos, casas o mixto. Solo organiza; no crea nada. |
| **Crear torre manual** | Crea una torre **vacía** (sin apartamentos). Casi nunca hace falta: el generador crea la torre solo. |
| **Generar casas** | Crea casas numeradas en masa (sin torres). |
| **Generar apartamentos** | Crea apartamentos en masa y la torre automáticamente. **Es la opción normal para edificios.** |

## Concepto clave: cómo se arma el número de apartamento

El identificador es **`{piso}{apartamento}`**:

- **Piso inicial** = en qué piso empiezan los apartamentos (1 en un edificio normal; 3 si los pisos 1–2 son recepción/parqueaderos).
- **Apto inicial** = el número del apartamento **dentro del piso** (casi siempre **1**), **no** el identificador completo.
  - Correcto: piso `3` + apto `1` → **301**
  - Error común: escribir `301` en "Apto inicial" → sale **3301**. El sistema ahora lo **rechaza** y la vista previa lo avisa en rojo.

Usa siempre la **vista previa en vivo**: te dice *"se generarán N apartamentos… Primero: 301 · Último: 1008"* antes de crear nada.

## Recetas

### 1) Edificio normal (arranca en el piso 1, una torre)
- Torre destino: **Crear torres nuevas**
- Nombre de la torre: `Torre` (o el nombre real)
- Piso inicial: `1` · Pisos: los que tenga · Torre desde/hasta: `1` / `1`
- Aptos por piso: los que tenga · Apto inicial: `1`
- Resultado: `101, 102 … ` (la torre toma el nombre exacto que escribiste, sin número).

### 2) Conjunto de varias torres
- Torre destino: **Crear torres nuevas**
- Nombre de la torre: `Torre` (prefijo) · Torre desde: `1` · Torre hasta: `N`
- Piso inicial: `1` · Pisos / Aptos por piso: según el conjunto · Apto inicial: `1`
- Resultado: **Torre 1, Torre 2 … Torre N**, cada una con sus apartamentos.

### 3) Edificio que arranca en un piso alto (ej. Senderos del Laurel)
Pisos 1–2 son recepción/parqueaderos; el primer apartamento es 301.
- Torre destino: **Crear torres nuevas** · Nombre: `Edificio Senderos del Laurel`
- Torre desde/hasta: `1` / `1`
- **Piso inicial: `3`** · Pisos: `8` · Aptos por piso: `8` · **Apto inicial: `1`**
- Resultado: `301 … 1008` (64 apartamentos) en la torre con su nombre exacto.

### 4) Conjunto de casas
- Tarjeta **Generar casas** → Prefijo `Casa `, Desde `1`, Hasta `N`, Relleno `0` (o `3` para `Casa 001`).
- Resultado: `Casa 1 … Casa N`.

## Generar dentro de una torre que ya existe
En **Torre destino** elige la torre del listado; los apartamentos se crean **dentro de ella** (se ocultan los campos de prefijo/rango). Útil para agregar unidades a una torre ya creada.

## Corregir una generación equivocada
En la tabla de inmuebles:
- **Casillas** + **"Eliminar seleccionados"** para borrar los marcados (funciona incluso entre páginas de la tabla).
- **"Eliminar todos los apartamentos" / "…las casas"** para limpiar una generación completa (incluye los no listados).
- **Protección:** nunca borra un inmueble que ya tenga censos o consentimientos asociados; te dice cuántos protegió.

La tabla tiene buscador, orden por columna y paginación (DataTables).

## Notas
- Borrar aquí es **definitivo** (para poder regenerar los mismos números). Por eso protege los que tienen datos.
- "Archivar" una torre solo funciona si está **vacía**.
