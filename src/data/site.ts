/** Company facts, navigation and contact details: one place, used by every page. */
export const SITE = {
  name: 'Hypergate',
  url: 'https://hypergate.com',
  company: 'Papers AG',
  street: 'Baarerstrasse 43',
  zip: '6300',
  city: 'Zug',
  country: 'CH',
  email: 'hi@hypergate.com',
  phone: '+41 44 500 88 95',
  phoneHref: 'tel:+41445008895',
  linkedin: 'https://www.linkedin.com/company/hypergate-ch/',
  youtube: 'https://www.youtube.com/channel/UCLwydNq12rSpIv9tzSxOH2g',
  x: 'https://twitter.com/hypergate_com',
  privacy: 'https://hypergate.com/privacy-policy/',
  partnerPortal: 'https://hypergate.com/partnerportal/',
  blog: 'https://hypergate.com/blog/',
} as const;

export const PRODUCTS = [
  { name: 'Hypergate Authenticator', href: '/authenticator-sso/', sub: 'Kerberos single sign-on for Android and iOS' },
  { name: 'Hypergate Files', href: '/files/', sub: 'Windows and NetApp shares on the phone' },
] as const;

export const NAV = [
  { label: 'Industries', href: '/industries/' },
  { label: 'Compatibility', href: '/supported-apps/' },
  { label: 'Blog', href: '/blog/' },
  { label: 'Contact', href: '/get-in-touch/' },
] as const;

export const CTA = { label: 'Request a demo', href: '/get-in-touch/' } as const;

/** Customers named on hypergate.com. Set as type, not logos, so the row stays calm and consistent. */
export const CUSTOMERS = [
  'Jefferies',
  'USPS',
  'European Court of Auditors',
  'Bayerische Staatskanzlei',
  'Suva',
  'Linz AG',
  'Jersey Police',
  'York Police',
  'Noble',
] as const;

export const EMMS = [
  { name: 'Microsoft Intune' },
  { name: 'Ivanti Neurons', note: 'formerly MobileIron' },
  { name: 'Omnissa Workspace ONE', note: 'formerly VMware' },
  { name: 'SOTI MobiControl' },
  { name: 'BlackBerry UEM' },
  { name: '42Gears' },
] as const;

export const APPS = [
  'Google Chrome', 'Microsoft Edge', 'Brave', 'SAP Fiori', 'Salesforce', 'ServiceNow', 'Workday',
  'Jira', 'Confluence', 'Slack', 'Zoom', 'Box', 'Evernote', 'myCWT', 'iSEC7 MED',
] as const;

/** Customer logos, as published on hypergate.com. w and h are the trimmed image sizes, used to balance optical size. */
export const CUSTOMER_LOGOS = [
  { name: 'Google', file: 'customers/google.webp', w: 1021, h: 336, s: 1.05 },
  { name: 'Jefferies', file: 'customers/jefferies.webp', w: 550, h: 120 },
  { name: 'United States Postal Service', file: 'customers/usps.webp', w: 560, h: 94 },
  { name: 'European Court of Auditors', file: 'customers/eca.webp', w: 543, h: 240, s: 1.4 },
  { name: 'Bayerische Staatskanzlei', file: 'customers/bayern.webp', w: 250, h: 240, s: 1.15 },
  { name: 'Suva', file: 'customers/suva.webp', w: 560, h: 141 },
  { name: 'Linz AG', file: 'customers/linz-ag.webp', w: 555, h: 66 },
  { name: 'States of Jersey Police', file: 'customers/jersey-police.webp', w: 196, h: 235, s: 1.15 },
  { name: 'York Regional Police', file: 'customers/york-police.webp', w: 169, h: 240, s: 1.15 },
  { name: 'Noble', file: 'customers/noble.webp', w: 508, h: 240 },
] as const;

/** EMM partner logos, as published on hypergate.com. */
export const EMM_LOGOS = [
  { name: 'Microsoft Intune', file: 'emm/microsoft.webp', w: 548, h: 80, s: 1.1 },
  { name: 'Ivanti Neurons', note: 'formerly MobileIron', file: 'emm/ivanti.webp', w: 560, h: 200, s: 0.82 },
  { name: 'Omnissa Workspace ONE', note: 'formerly VMware', file: 'emm/vmware.webp', w: 560, h: 85 },
  { name: 'SOTI MobiControl', file: 'emm/soti.webp', w: 560, h: 121 },
  { name: 'BlackBerry UEM', file: 'emm/blackberry.webp', w: 524, h: 92 },
  { name: '42Gears', file: 'emm/42gears.webp', w: 560, h: 71, s: 1.08 },
] as const;

export const CASE_STUDY = { href: 'https://blog.google/products/android-enterprise/jefferies-case-study/', customer: 'Jefferies', source: 'Google' } as const;
