import { useEffect, useState } from 'react'
import { usePage } from '@inertiajs/react'

export default function FlashMessages({ hideErrorSummary = false }) {
  const { errors = {}, flash = {} } = usePage().props
  const [dismissed, setDismissed] = useState([])
  const messages = [
    flash.success && { key: 'success', type: 'success', icon: 'fa-circle-check', text: flash.success },
    flash.error && { key: 'error', type: 'error', icon: 'fa-circle-exclamation', text: flash.error },
    !hideErrorSummary && Object.keys(errors).length > 0 && {
      key: 'validation',
      type: 'error',
      icon: 'fa-circle-exclamation',
      text: (
        <>
          <strong>Please fix the following:</strong>
          <ul>{Object.values(errors).map((error, index) => <li key={index}>{error}</li>)}</ul>
        </>
      ),
    },
  ].filter(Boolean)

  useEffect(() => {
    const timer = window.setTimeout(() => setDismissed((current) => [...current, 'success']), 5000)
    return () => window.clearTimeout(timer)
  }, [])

  return messages
    .filter(({ key }) => !dismissed.includes(key))
    .map(({ key, type, icon, text }) => (
      <div className={`flash flash-${type}`} role={type === 'success' ? 'status' : 'alert'} key={key}>
        <i className={`fa-solid ${icon}`} />
        {key === 'validation' ? <div>{text}</div> : <span>{text}</span>}
        <button className="flash-x" type="button" aria-label="Dismiss" onClick={() => setDismissed((current) => [...current, key])}>
          <i className="fa-solid fa-xmark" />
        </button>
      </div>
    ))
}
