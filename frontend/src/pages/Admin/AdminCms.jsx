import { useState } from 'react'
import AdminTabs from '../../components/admin/AdminTabs'
import PageHeader from '../../components/admin/PageHeader'
import CmsEnquiries from './cms/CmsEnquiries'
import CmsFaqs from './cms/CmsFaqs'
import CmsPages from './cms/CmsPages'
import CmsPosts from './cms/CmsPosts'
import CmsSections from './cms/CmsSections'
import CmsTeam from './cms/CmsTeam'
import CmsTestimonials from './cms/CmsTestimonials'

const tabs = [
  { key: 'pages', label: 'Pages' },
  { key: 'posts', label: 'Blog posts' },
  { key: 'faqs', label: 'FAQs' },
  { key: 'sections', label: 'Homepage' },
  { key: 'testimonials', label: 'Testimonials' },
  { key: 'team', label: 'Team' },
  { key: 'enquiries', label: 'Enquiries' },
]

function AdminCms() {
  const [active, setActive] = useState('pages')

  return (
    <div>
      <PageHeader
        eyebrow="Website"
        subtitle="Manage public website content, homepage sections and contact enquiries."
        title="Content management"
      />
      <AdminTabs active={active} onChange={setActive} tabs={tabs} />
      {active === 'pages' && <CmsPages />}
      {active === 'posts' && <CmsPosts />}
      {active === 'faqs' && <CmsFaqs />}
      {active === 'sections' && <CmsSections />}
      {active === 'testimonials' && <CmsTestimonials />}
      {active === 'team' && <CmsTeam />}
      {active === 'enquiries' && <CmsEnquiries />}
    </div>
  )
}

export default AdminCms
