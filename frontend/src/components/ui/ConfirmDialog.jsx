import { Modal } from './Modal'
import { Button } from './Button'

export function ConfirmDialog({ abierto, titulo, mensaje, textoConfirmar = 'Confirmar', peligro = false, cargando, onConfirmar, onCancelar }) {
  return (
    <Modal abierto={abierto} titulo={titulo} onCerrar={onCancelar} ancho="sm">
      <p>{mensaje}</p>
      <div className="form-actions">
        <Button variante="secundario" onClick={onCancelar}>Cancelar</Button>
        <Button variante={peligro ? 'peligro' : 'primario'} cargando={cargando} onClick={onConfirmar}>{textoConfirmar}</Button>
      </div>
    </Modal>
  )
}
