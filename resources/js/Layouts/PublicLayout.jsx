import { usePage } from '@inertiajs/react'
import FlashMessages from '../Components/FlashMessages'
import SiteFooter from '../Components/SiteFooter'
import SiteHeader from '../Components/SiteHeader'

export default function PublicLayout({ children }) {
  const { flash = {} } = usePage().props

  return (
    <>
      <SiteHeader />
      <main>
        {(flash.success || flash.error) && (
          <div className="wrap" style={{ paddingBottom: 0, paddingTop: 24 }}>
            <FlashMessages hideErrorSummary />
          </div>
        )}
        {children}
      </main>
      <SiteFooter />
    </>
  )
}
