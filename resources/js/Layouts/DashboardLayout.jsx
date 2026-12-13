import { useState } from 'react'
import { usePage } from '@inertiajs/react'
import AdminSidebar from '../Components/AdminSidebar'
import FlashMessages from '../Components/FlashMessages'
import SiteHeader from '../Components/SiteHeader'
import StudentSidebar from '../Components/StudentSidebar'

export default function DashboardLayout({ children }) {
  const { auth = {} } = usePage().props
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const closeSidebar = () => setSidebarOpen(false)
  const Sidebar = auth.user?.role === 'admin' ? AdminSidebar : StudentSidebar

  return (
    <>
      <SiteHeader withSidebar onToggleSidebar={() => setSidebarOpen((open) => !open)} />
      <div className="shell">
        {sidebarOpen && <button className="side-backdrop" type="button" onClick={closeSidebar} aria-label="Close dashboard menu" />}
        <Sidebar open={sidebarOpen} onNavigate={closeSidebar} />
        <main className="content">
          <FlashMessages />
          {children}
        </main>
      </div>
    </>
  )
}
