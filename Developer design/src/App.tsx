import { useEffect, useRef, useState } from 'react';

type PortfolioData = {
  name?: string; about?: string; photo?: string; resume?: string; csrfToken?: string;
  contactEndpoint?: string; databaseError?: string;
  projects?: PortfolioProject[];
  skillGroups?: Array<[string, string]>;
  certificates?: Array<{ title: string; issuer?: string; issueDate?: string; description?: string }>;
  links?: { github?: string; linkedin?: string; email?: string };
};
type PortfolioProject = { id?: number; name: string; type: string; tag: string; desc: string; url?: string; detailsUrl?: string; secondUrl?: string; extraLinks?: Array<{ label: string; url: string }> };
declare global { interface Window { portfolioData?: PortfolioData } }
const portfolioData = window.portfolioData ?? {};

const navigation = ['Home', 'About', 'Services', 'Skills', 'Experience', 'Projects', 'Education', 'Certificates', 'Contact'];
const services = [
  ['code', 'Website Development', 'Thoughtful websites that bring together clean code, considered design, and a seamless user experience.'],
  ['grid', 'Web Applications', 'Purpose-built digital tools that turn complex requirements into intuitive everyday experiences.'],
  ['pen', 'UI/UX Design', 'Human-centered interfaces, from the first wireframe to the final thoughtful interaction.'],
  ['phone', 'Responsive Design', 'Consistent, accessible experiences that feel right on every screen, big or small.'],
  ['spark', 'AI-assisted Development', 'Exploring AI coding tools to support ideation, problem-solving, and development workflows.'],
  ['flow', 'AI Automation', 'Connecting tools and ideas to explore smarter workflows and reduce repetitive work.'],
];
const fallbackSkillGroups = [
  ['Frontend Development', 'React · Responsive websites · Interface development'],
  ['Backend Development', 'PHP · ASP.NET · ASP.NET Core'],
  ['Database Management', 'MySQL · SQL Server · Firebase'],
  ['Web & Application Development', 'Web applications · Flutter · Mobile applications'],
  ['UI/UX Design', 'Figma · UI design · Prototyping · Testing'],
  ['AI & Automation', 'GitHub Copilot · Cloud AI · ChatGPT · n8n · Google Flow'],
  ['Professional Skills', 'Communication · Problem solving · Team collaboration · Adaptability'],
];
const fallbackProjects: PortfolioProject[] = [
  ['Restaurant Ordering System', 'Professional', 'GitHub Copilot', 'QR-based table ordering system with admin-side order tracking.', 'https://virtual-rudra-f50v19ibn-travel-2353.vercel.app/menu'],
  ['KRAFO — Business Website', 'Professional', 'PHP · MySQL · Team project', 'Business website presenting honeycomb paper packaging products and export information.', 'https://krafo.in/'],
  ['Travel Website', 'Professional', 'AI-assisted development', 'Designed and developed a travel website using AI-assisted web development.', 'https://travel-website-theta-snowy.vercel.app/'],
  ['Dental Clinics — Ivory & Royal', 'Professional', 'Web development', 'Clinic websites showcasing treatments, services, and appointment requests.', 'https://ivory-dental-clinic-delta.vercel.app/', 'https://royal-dental-clinic-liart.vercel.app/'],
  ['Coffee Shop Website', 'Professional', 'Claude AI', 'Designed a coffee shop website with AI-assisted design tools.', 'https://coffee-shop-website-tau-nine.vercel.app/Slowpour%20Coffee.dc.html'],
  ['Vedara Perfume E-Commerce', 'Professional', 'GitHub Copilot', 'An e-commerce website for showcasing perfume products.', 'https://vedaraperfumewebsite.vercel.app/'],
  ['Nex AI Institute', 'Professional', 'Education website', 'Designed an educational institute website.', 'https://nex-ai-institute-eduction-site.vercel.app/'],
  ['JP Jewellers', 'Professional', 'Business website', 'Designed a jewellery business website.', 'https://jp-jewellers-website-2026.vercel.app/'],
  ['Toy Shop & Watch E-Commerce', 'Academic', 'PHP · MySQL', 'E-commerce website with an admin panel, product management, cart, wishlist, billing, and search.'],
  ['Employee Task Management', 'Academic', 'ASP.NET Core · Figma', 'Employee and task management features, UI design, team development, and testing during a 24-hour hackathon.'],
  ['Hastkala Hub', 'Academic', 'React', 'A platform for local artists and handmade products, with User, Artist, and Admin dashboards, product listings, and order management.'],
  ['College Suggestion Box App', 'Academic', 'Flutter · Firebase', 'Student and staff suggestion and complaint application with Admin and Super Admin functionality.'],
  ['Plant Nursery Website', 'Academic', 'ASP.NET · SQL Server', 'Nursery website with an admin panel, plant and customer management, CRUD operations, and search.'],
].map(([name, type, tag, desc, url, secondUrl], i) => ({
  name, type, tag, desc, url, secondUrl,
}));
const projectWords = (name: string) => name.replace(/([a-z0-9])([A-Z])/g, '$1 $2').toLowerCase().match(/[a-z0-9]+/g)?.filter(word => !['a', 'and', 'app', 'e', 'system', 'the', 'web', 'website', 'websites'].includes(word)).map(word => word.endsWith('s') ? word.slice(0, -1) : word) || [];
const sameProject = (a: string, b: string) => {
  const first = projectWords(a), second = projectWords(b);
  const shared = first.filter(word => second.includes(word)).length;
  return first.join('') === second.join('') || (shared >= 2 && shared === Math.min(first.length, second.length));
};
const databaseProjects = portfolioData.projects || [];
const projects: Array<PortfolioProject & { detailsUrl: string }> = [
  ...databaseProjects.map(project => {
    const fallback = fallbackProjects.find(item => sameProject(item.name, project.name));
    return {
      ...fallback, ...project,
      type: portfolioData.databaseError && fallback ? fallback.type : project.type,
      tag: project.tag || fallback?.tag || '', desc: project.desc || fallback?.desc || '',
      url: project.url || fallback?.url || '', secondUrl: project.secondUrl || fallback?.secondUrl,
      detailsUrl: project.detailsUrl || '', extraLinks: [...(fallback?.extraLinks || []), ...(project.extraLinks || [])],
    };
  }),
  ...fallbackProjects.filter(item => !databaseProjects.some(project => sameProject(item.name, project.name))).map(project => ({ ...project, detailsUrl: '' })),
];
const skillGroups = portfolioData.skillGroups?.length ? portfolioData.skillGroups : fallbackSkillGroups;
const certificates: NonNullable<PortfolioData['certificates']> = portfolioData.certificates?.length ? portfolioData.certificates : [
  { title: 'Soft Skills Training Certificate' },
  { title: '24-Hour CodeMind AI Hackathon Participation' },
  { title: 'AI Build-a-thon Participation' },
];
const experience = [
  { role: 'AI-Assisted Web Developer', company: 'Virtual Rudra', date: '10 October 2026 – Present', status: 'Current employment', items: ['AI-assisted web and mobile application development.', 'Debugging, UI/UX design, and AI automation.'] },
  { role: 'AI-Assisted Web Developer Intern', company: 'Virtual Rudra', date: 'August – October 2026 · 2 months', status: 'Internship', items: ['Learned prompt writing and AI-assisted web and app development using GitHub Copilot, Cloud AI, and ChatGPT.', 'Practiced debugging, UI/UX design, mobile app development, n8n automation, and AI video generation using Google Flow.'] },
  { role: 'Business Development & Web Development Intern', company: 'Grow Pioneer', date: 'June – July 2026', status: 'Internship', items: ['Generated leads, conducted international client outreach, and created cold messages and social media content.', 'Developed the KRAFO business website using PHP and MySQL, presenting honeycomb packaging products and export information.'] },
];
const education = [
  ['Master of Computer Applications (MCA)', 'R K University', '2025–2027', 'Currently Pursuing MCA sem 4.'],
  ['Bachelor of Computer Applications (BCA)', 'Saurashtra University', '2022–2025', '77%'],
  ['Higher Secondary (12th)', 'Kotak School', '2022', '75%'],
  ['Secondary (10th)', 'Kotak School', '2020', '74%'],
];

function Portrait({ small = false }: { small?: boolean }) {
  const [failed, setFailed] = useState(false);
  return <div className={small ? 'h-12 w-12 shrink-0 overflow-hidden rounded-full border border-white/30' : 'relative min-h-[400px] overflow-hidden rounded-sm bg-[#222521] lg:min-h-[460px]'}>
    {failed ? <div className="flex h-full min-h-inherit items-center justify-center bg-[#0b2e4f] p-3 text-white"><svg viewBox="0 0 100 100" role="img" aria-label={`${portfolioData.name || 'Mayuri Zala'} portrait unavailable`} className="h-full w-full"><circle cx="50" cy="34" r="17" fill="#b4cbd5" /><path d="M15 94c0-40 70-40 70 0" fill="#b4cbd5" /></svg></div> : <img src={portfolioData.photo || `${import.meta.env.BASE_URL}images/mayuri-zala.jpeg`} alt={`${portfolioData.name || 'Mayuri Zala'}, web developer and UI/UX designer`} onError={() => setFailed(true)} className={small ? 'h-full w-full object-cover object-[50%_25%]' : 'absolute inset-0 h-full w-full object-cover object-[50%_30%]'} />}
    {!small && <div className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/90 to-transparent px-7 pb-7 pt-20 text-white"><p className="text-2xl font-medium tracking-tight">Mayuri Zala</p><p className="mt-2 text-sm text-slate-200">Web Developer & UI/UX Designer · Rajkot, India</p></div>}
  </div>;
}

function Icon({ name = 'arrow', className = '' }: { name?: string; className?: string }) {
  const paths: Record<string, React.ReactNode> = {
    github: <><path d="M9 19c-4 1-4-2-6-2m12 5v-4c0-1 .2-2-.5-2.5 3-.3 6-1.5 6-6a5 5 0 0 0-1.3-3.4A5 5 0 0 0 19 2s-1.2-.4-4 1.3a13 13 0 0 0-6 0C6.2 1.6 5 2 5 2a5 5 0 0 0-.2 4.1A5 5 0 0 0 3.5 9.5c0 4.5 3 5.7 6 6C8.8 16 9 17 9 18v4" /></>,
    linkedin: <><rect x="3" y="3" width="18" height="18" rx="2" /><path d="M7 10v7m0-10v.1M11 17v-7m0 3c0-4 6-4 6 0v4" /></>,
    mail: <><rect x="2" y="4" width="20" height="16" rx="3" /><path d="m3 6 9 7 9-7" /></>,
    call: <path d="M8 3H4c-3 9 8 20 17 17v-4l-5-2-2 2a16 16 0 0 1-6-6l2-2-2-5Z" />,
    react: <><circle cx="12" cy="12" r="1.5" fill="currentColor" /><ellipse cx="12" cy="12" rx="11" ry="4" /><ellipse cx="12" cy="12" rx="11" ry="4" transform="rotate(60 12 12)" /><ellipse cx="12" cy="12" rx="11" ry="4" transform="rotate(120 12 12)" /></>,
    database: <><ellipse cx="12" cy="5" rx="9" ry="3" /><path d="M3 5v14c0 4 18 4 18 0V5M3 12c0 4 18 4 18 0" /></>,
    figma: <><rect x="5" y="2" width="14" height="7" rx="3.5" /><rect x="5" y="9" width="7" height="13" rx="3.5" /><circle cx="15.5" cy="12.5" r="3.5" /><path d="M12 2v7H8.5a3.5 3.5 0 0 0 0 7H12" /></>,
    arrow: <path d="M5 12h14m-6-6 6 6-6 6" />,
    diagonal: <path d="M6 18 18 6M6 6h12v12" />,
    code: <><path d="m8 7-5 5 5 5m8-10 5 5-5 5m-3-13-2 16" /></>,
    grid: <><rect x="3" y="3" width="18" height="18" rx="3" /><path d="M3 9h18M9 9v12" /></>,
    pen: <><path d="m4 16-1 5 5-1L20 8l-4-4L4 16Zm9-9 4 4" /><path d="m16 4 2-2 4 4-2 2" /></>,
    phone: <><rect x="6" y="2" width="12" height="20" rx="3" /><path d="M10 18h4" /></>,
    spark: <path d="m12 2 3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7Z" />,
    flow: <><rect x="2" y="9" width="6" height="6" rx="1" /><rect x="16" y="2" width="6" height="6" rx="1" /><rect x="16" y="16" width="6" height="6" rx="1" /><path d="M8 12h4V5h4m-4 7v7h4" /></>,
    menu: <path d="M4 6h16M4 12h16M4 18h16" />,
    close: <path d="m6 6 12 12M6 18 18 6" />,
    globe: <><circle cx="12" cy="12" r="9" /><ellipse cx="12" cy="12" rx="4" ry="9" /><path d="M3 12h18" /></>,
  };
  return <svg className={`h-5 w-5 shrink-0 ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{paths[name] || paths.arrow}</svg>;
}

function ContactLinks({ light = false, compact = false }: { light?: boolean; compact?: boolean }) {
  const links = [
    ['github', 'GitHub', portfolioData.links?.github || 'github.com/Mayurizala25', portfolioData.links?.github || 'https://github.com/Mayurizala25'],
    ['linkedin', 'LinkedIn', 'Connect professionally', portfolioData.links?.linkedin || 'https://linkedin.com/in/mayuri-zala-25mz'],
    ['mail', 'Email', portfolioData.links?.email || 'mayurizala25@gmail.com', `mailto:${portfolioData.links?.email || 'mayurizala25@gmail.com'}`],
    ['call', 'Phone', '+91 94096 54191', 'tel:+919409654191'],
  ];
  return <div className={compact ? 'flex flex-wrap gap-2' : 'grid gap-3 sm:grid-cols-2'}>
    {links.map(([icon, title, detail, href]) => <a key={title} href={href} target={href.startsWith('https') ? '_blank' : undefined} rel={href.startsWith('https') ? 'noopener noreferrer' : undefined}
      aria-label={`${title}: ${detail}`} className={`group flex min-h-12 min-w-0 items-center gap-3 rounded-md border p-3 text-sm transition duration-300 ease-out hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#77a9c5] ${light ? 'border-white/25 bg-white/5 text-white hover:border-white/60 hover:bg-white/10' : 'border-[#bfcdd0] bg-[#f7f4ec] hover:border-[#3978a8] hover:bg-white'}`}>
      <Icon name={icon} /><span className="min-w-0">{compact ? title : <><span className="block font-semibold">{title}</span><span className="mt-1 block break-all text-sm">{detail}</span></>}</span>{!compact && <Icon name="diagonal" className="ml-auto" />}
    </a>)}
  </div>;
}

function Reveal({ children, className = '' }: { children: React.ReactNode; className?: string }) {
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const node = ref.current;
    if (!node || window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
    const observer = new IntersectionObserver(entries => {
      if (entries[0].isIntersecting) {
        node.animate([{ transform: 'translateY(22px)' }, { transform: 'translateY(0)' }], { duration: 650, easing: 'cubic-bezier(.22,1,.36,1)' });
        observer.disconnect();
      }
    }, { threshold: 0.12 });
    observer.observe(node);
    return () => observer.disconnect();
  }, []);
  return <div ref={ref} className={className}>{children}</div>;
}

function SectionLabel({ children, light = false }: { children: React.ReactNode; light?: boolean }) {
  return <p className={`mb-4 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.19em] ${light ? 'text-slate-300' : 'text-[#476075]'}`}><span className="h-px w-7 bg-current" />{children}</p>;
}

function MiniInterface({ dark = false, hero = false }: { dark?: boolean; hero?: boolean }) {
  return <div className={`h-full overflow-hidden rounded-md p-4 ${dark ? 'bg-[#102e40] text-white' : 'bg-[#f6f5f0] text-[#172e36]'}`}>
    <div className="flex items-center justify-between border-b border-current/15 pb-3"><span className={hero ? 'flex items-center gap-1.5 font-serif text-xl tracking-tight text-[#0b2e4f]' : 'text-xs font-bold tracking-widest'}>{hero && <span className="h-2 w-2 rounded-full bg-[#3978a8]" />}forma.</span><div className="flex gap-2"><i className="h-1 w-5 bg-current/30" /><i className="h-1 w-5 bg-current/30" /></div></div>
    <div className="grid h-[76%] grid-cols-2 items-center gap-3"><div>
      <span className={hero ? 'inline-flex items-center gap-1.5 text-xs font-medium tracking-wide text-[#36586e]' : 'text-xs'}>{hero && <span className="h-px w-3 bg-[#3978a8]" />}DIGITAL, REIMAGINED</span>
      <p className={hero ? 'my-3 font-serif text-[clamp(1.5rem,2.4vw,2.3rem)] leading-[0.98] tracking-[-0.04em] text-[#0b2e4f]' : 'my-3 font-serif text-3xl leading-none'}>Less noise.<br />{hero ? <span className="italic text-[#3978a8]">More meaning.</span> : 'More meaning.'}</p>
      <div className={hero ? 'mt-4 inline-flex items-center gap-2 rounded-full bg-[#0b2e4f] px-3 py-2 text-xs text-white shadow-[0_4px_10px_#0b2e4f25]' : 'mt-4 h-5 w-16 rounded-sm bg-[#25566b]'}>{hero && <>Explore<Icon name="diagonal" className="h-3 w-3" /></>}</div>
    </div><div className="relative flex h-36 items-center justify-center rounded-[45%_45%_8%_8%] bg-[#d6dbcf]">
      <div className={hero ? 'relative z-10 h-28 w-20 rotate-[-24deg] rounded-[48%] border-[15px] border-[#42667f] bg-gradient-to-br from-[#071d33] to-[#638ba1] shadow-[inset_3px_3px_6px_#071d3380,5px_10px_0_#163e58,15px_22px_24px_#071d3340] before:absolute before:-inset-[13px] before:rounded-[48%] before:border before:border-[#d8e8ed]/60' : 'h-24 w-20 rotate-[-18deg] rounded-[45%] border-[12px] border-[#496c69] shadow-xl'} />
      <div className={hero ? 'absolute bottom-2 -right-1 h-14 w-14 rounded-full bg-[radial-gradient(circle_at_30%_25%,#f7f4ec_0%,#a9c2cf_35%,#42667f_75%,#0b2e4f_100%)] shadow-[5px_10px_14px_#0b2e4f40]' : 'absolute bottom-2 right-0 h-14 w-14 rounded-full bg-[#b5c6bf]'} />
    </div></div>
  </div>;
}

function HeroWorkspace() {
  return <div className="relative mx-auto h-[340px] w-full max-w-[620px] select-none sm:h-[400px]" role="img" aria-label="Decorative development workspace with a laptop, mobile layout, design panels, and connected workflow nodes">
    <div className="absolute inset-8 rounded-full bg-[radial-gradient(ellipse_at_center,#6f9cb329_0%,#3978a814_45%,transparent_72%)] blur-[28px]" />
    <div className="absolute inset-4 rounded-full border border-[#b4cbd5]/20 shadow-[0_22px_0_-21px_#b4cbd550,0_44px_0_-43px_#b4cbd530] [transform:rotateX(55deg)]" />
    <div className="absolute left-[2%] top-[9%] w-40 rotate-[-8deg] rounded-lg border border-white/20 bg-[#163c56] p-4 shadow-2xl motion-safe:animate-[float_7s_ease-in-out_infinite]">
      <div className="mb-4 flex items-center gap-2 text-xs font-medium tracking-wide text-white"><span className="flex h-7 w-7 items-center justify-center rounded-md border border-white/20 bg-gradient-to-br from-[#63869a] to-[#1b4865] shadow-sm"><Icon name="pen" className="h-4 w-4" /></span>Design canvas</div><div className="grid grid-cols-3 gap-2">{[1, 2, 3, 4, 5, 6].map(i => <div key={i} className={`relative flex h-8 items-center justify-center overflow-hidden rounded border p-1 shadow-[inset_0_1px_0_#ffffff15] ${i === 2 ? 'border-[#c7e0ed]/70 bg-gradient-to-br from-[#8db4c8] to-[#3978a8]' : 'border-white/20 bg-gradient-to-br from-white/10 to-white/[0.02]'}`}>
        {i <= 3 ? <div className="w-full"><div className="mb-1 h-1 w-1/2 rounded-full bg-white/70" /><div className={`h-3 rounded-sm ${i === 2 ? 'bg-[#f7f4ec]/80' : 'border border-white/30 bg-white/10'}`} /></div> : i === 4 ? <div className="grid w-full grid-cols-2 gap-1"><span className="h-4 rounded-sm bg-white/25" /><span className="h-4 rounded-sm border border-white/35" /></div> : i === 5 ? <div className="h-5 w-5 rounded-full border-[3px] border-[#a8cadb] border-t-transparent" /> : <div className="w-full space-y-1"><div className="h-1 rounded bg-white/50" /><div className="h-1 w-3/4 rounded bg-white/30" /><div className="h-1 w-1/2 rounded bg-white/20" /></div>}
      </div>)}</div>
    </div>
    <div className="absolute right-[1%] top-[8%] w-44 rotate-[8deg] rounded-lg border border-white/20 bg-[#15364f] p-4 shadow-2xl">
      <div className="flex justify-between text-xs text-slate-200"><span className="font-semibold tracking-wide text-white">Overview<span className="ml-2 inline-block h-1.5 w-1.5 rounded-full bg-[#b4cbd5]" /></span><span className="flex h-5 w-5 items-center justify-center rounded-full border border-white/30 bg-white/10"><Icon name="diagonal" className="h-3 w-3" /></span></div><div className="mt-3 flex h-14 items-end gap-2">{[35, 55, 44, 75, 62, 90, 78].map((h, i) => <div key={i} className={`relative flex-1 rounded-t-[3px] border-t border-white/50 shadow-[0_0_0_1px_#ffffff08] ${i === 5 ? 'bg-gradient-to-t from-[#3978a8] to-[#edf3f3]' : 'bg-gradient-to-t from-[#285370] to-[#8fb5c8]'}`} style={{ height: `${h}%` }} />)}</div>
    </div>
    <div className="absolute left-[13%] top-[29%] h-[215px] w-[75%] rotate-[-7deg] rounded-xl border-[5px] border-[#91a4b0] bg-[#0d1c28] p-2 shadow-[0_30px_60px_#0008] sm:h-[255px]">
      <div className="absolute left-1/2 top-0 h-1 w-1 rounded-full bg-slate-300" /><MiniInterface hero />
      <div className="absolute -bottom-5 -left-[9%] h-5 w-[118%] rounded-b-[50%] border-t border-[#e8f0f4] bg-gradient-to-b from-[#d3dfe5] via-[#92a8b6] to-[#3d586c] shadow-[0_16px_22px_-8px_#0009] before:absolute before:left-[40%] before:top-0 before:h-1 before:w-[20%] before:rounded-b-full before:bg-[#647e90] after:absolute after:inset-x-5 after:bottom-1 after:h-px after:bg-white/25" />
    </div>
    <div className="absolute right-[1%] top-[43%] h-[205px] w-[101px] rotate-[11deg] rounded-[22px] border-[4px] border-[#8197a6] bg-[#f7f4ec] p-2 shadow-2xl motion-safe:animate-[float_6s_ease-in-out_infinite]">
      <div className="relative mx-auto mb-3 h-2 w-9 rounded-full bg-[#071d33] shadow-[inset_0_1px_2px_#000] after:absolute after:right-1.5 after:top-0.5 after:h-1 after:w-1 after:rounded-full after:bg-[#3978a8]" /><p className="font-serif text-base tracking-tight text-[#0b2e4f]">forma<span className="text-[#3978a8]">.</span></p><div className="mt-3 h-20 rounded-t-full bg-[#c2d0c5] p-3"><div className="h-full -rotate-[25deg] rounded-full border-[9px] border-[#53768b] bg-gradient-to-br from-[#0b2e4f] to-[#9cb6c5] shadow-[inset_2px_2px_3px_#071d3380,3px_4px_0_#1b405b,6px_8px_9px_#071d3330]" /></div><p className="mt-2 font-serif text-base leading-[1.05] tracking-tight text-[#0b2e4f]">Made for<br /><span className="italic text-[#365e78]">every screen.</span></p><div className="mt-2 flex h-4 w-14 items-center justify-center rounded-full bg-gradient-to-r from-[#0b2e4f] to-[#3978a8] shadow-sm"><span className="h-px w-5 bg-white/80" /><span className="ml-1 text-xs leading-none text-white">↗</span></div>
    </div>
    <div className="absolute bottom-[2%] left-[7%] flex rotate-[-4deg] items-center gap-3 rounded-xl border border-white/20 bg-[#15374e] px-4 py-3 shadow-xl"><span className="rounded-lg border border-[#b4cbd5]/40 bg-gradient-to-br from-[#63869a] to-[#163e58] p-2.5 text-white shadow-[inset_0_1px_0_#ffffff30,0_3px_8px_#071d3340]"><Icon name="flow" /></span><div><p className="flex items-center gap-1.5 text-xs font-medium tracking-wide text-[#d1e1e9]">IDEA <span className="text-[#a6c4d5]">→</span> CODE <span className="text-[#a6c4d5]">→</span> EXPERIENCE</p><p className="mt-1 font-serif text-xl tracking-tight text-[#f7f4ec]">Thoughtfully <span className="italic text-[#b4cbd5]">connected.</span></p></div></div>
    <div className="absolute bottom-[1%] right-[16%] flex h-14 w-14 rotate-12 items-center justify-center rounded-[16px] border border-[#c2d6e1]/50 bg-gradient-to-br from-[#7396ac] via-[#2a5371] to-[#0b2e4f] text-[#f7f4ec] shadow-[inset_0_2px_1px_#ffffff40,3px_5px_0_#071d33,8px_14px_20px_#0005]"><Icon name="code" className="h-7 w-7" /></div>
  </div>;
}

export default function App() {
  const [menuOpen, setMenuOpen] = useState(false);
  const [activeSection, setActiveSection] = useState('Home');
  useEffect(() => {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => { if (entry.isIntersecting) setActiveSection(navigation.find(n => n.toLowerCase() === entry.target.id) || 'Home'); });
    }, { rootMargin: '-15% 0px -60% 0px', threshold: 0 });
    navigation.forEach(n => { const node = document.getElementById(n.toLowerCase()); if (node) observer.observe(node); });
    return () => observer.disconnect();
  }, []);
  const [filter, setFilter] = useState('All Work');
  const [saved, setSaved] = useState('');
  const [form, setForm] = useState(() => {
    try { return JSON.parse(localStorage.getItem('portfolio-contact-draft') || '{"name":"","email":"","message":""}') as { name: string; email: string; message: string }; }
    catch { return { name: '', email: '', message: '' }; }
  });
  const linkClass = 'inline-flex min-h-12 items-center justify-center gap-3 rounded-md px-6 text-sm font-medium transition duration-300 ease-out hover:-translate-y-0.5 active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#77a9c5]';
  return <div className="overflow-x-hidden bg-[#f7f4ec] font-sans text-[#102e46] selection:bg-[#b4d0dd]">
    {portfolioData.databaseError && <div className="border-b border-amber-300 bg-amber-50 px-6 py-3 text-center text-sm text-amber-950" role="status">{portfolioData.databaseError}</div>}
    <div id="home" className="relative bg-[#0b2e4f] pt-20 text-white">
      <header className="fixed inset-x-0 top-0 z-40 border-b border-white/15 bg-[#0b2e4f]/95 shadow-sm backdrop-blur-xl">
        <div className="mx-auto flex min-h-20 max-w-[1400px] items-center justify-between gap-4 px-6 lg:px-12">
          <a href="#home" aria-label="Mayuri Zala home" className="flex min-h-11 items-center gap-2 text-2xl font-semibold tracking-[-0.07em]">mz<span className="text-[#9cc1d5]">.</span><span className="ml-2 border-l border-white/30 pl-3 text-xs font-normal tracking-[0.15em] text-slate-300">MAYURI ZALA</span></a>
          <nav className="hidden items-center gap-4 xl:flex" aria-label="Main navigation">{navigation.slice(0, -1).map(item => <a key={item} href={`#${item.toLowerCase()}`} aria-current={activeSection === item ? 'location' : undefined} className={`flex min-h-11 items-center border-b-2 text-sm transition hover:text-white focus-visible:ring-2 ${activeSection === item ? 'border-[#b4cbd5] text-white' : 'border-transparent text-slate-300'}`}>{item}</a>)}</nav>
          <a href="#contact" className={`${linkClass} hidden border border-white/30 hover:bg-white/10 sm:inline-flex`}>Let's talk <Icon name="diagonal" /></a>
          <button aria-label={menuOpen ? 'Close navigation' : 'Open navigation'} aria-expanded={menuOpen} onClick={() => setMenuOpen(!menuOpen)} className="flex h-11 w-11 items-center justify-center rounded border border-white/30 focus-visible:ring-2 xl:hidden"><Icon name={menuOpen ? 'close' : 'menu'} /></button>
        </div>
        {menuOpen && <nav aria-label="Mobile navigation" className="absolute left-0 right-0 grid grid-cols-2 border-b border-white/20 bg-[#071d33] px-6 py-4 shadow-xl xl:hidden">{navigation.map(item => <a className="flex min-h-11 items-center text-sm text-slate-200 focus-visible:ring-2" key={item} href={`#${item.toLowerCase()}`} onClick={() => setMenuOpen(false)}>{item}</a>)}</nav>}
      </header>
      <main>
        <section className="relative mx-auto grid max-w-[1400px] items-center gap-4 px-6 pb-8 pt-10 lg:min-h-[590px] lg:grid-cols-[1.04fr_1fr] lg:px-12 lg:pb-12 lg:pt-12">
          <div className="relative z-10">
            <p className="mb-4 text-xs font-medium tracking-[0.22em] text-slate-300">CREATIVE MIND. DEVELOPER AT HEART.</p>
            <p className="mb-5 text-3xl font-semibold tracking-[-0.04em] motion-safe:animate-[text-reveal_800ms_cubic-bezier(.22,1,.36,1)_both] md:text-4xl">{portfolioData.name || 'Mayuri Zala'}<span className="text-[#b4cbd5]">.</span></p>
            <h1 className="max-w-[650px] text-[clamp(3.1rem,5.1vw,5.1rem)] font-medium leading-[1.06] tracking-[-0.065em] motion-safe:animate-[text-reveal_1000ms_cubic-bezier(.22,1,.36,1)_both]">Building modern<br />digital <span className="font-serif italic text-[#b4cbd5]">experiences.</span></h1>
            <div className="mt-4 flex flex-wrap gap-2">{['Website Development', 'Web Application Development', 'UI/UX Design'].map((label, i) => <span key={label} className="inline-flex items-center gap-2 rounded border border-white/20 bg-white/5 px-3 py-2 text-sm text-slate-200"><Icon name={['code', 'grid', 'pen'][i]} />{label}</span>)}</div>
            <p className="mt-4 max-w-[485px] text-sm leading-7 text-slate-300">I’m Mayuri, an MCA student and AI-Assisted Web Developer based in Rajkot, India. I create websites, web applications, and mobile experiences—bringing creative design, practical code, and intelligent automation together.</p>
            <div className="mt-4 flex flex-wrap gap-3"><a href="#projects" className={`${linkClass} bg-[#f7f4ec] text-[#102e46] hover:bg-white`}>Explore my work <Icon name="diagonal" /></a><a href="#contact" className={`${linkClass} border border-white/30 hover:bg-white/10`}>Let's connect <Icon name="arrow" /></a></div>
            <div className="mt-4"><ContactLinks light compact /></div>
            <div className="mt-4 flex items-center gap-3"><Portrait small /><p className="text-xs leading-5 text-slate-300">{portfolioData.name || 'Mayuri Zala'} · Rajkot, India<br /><a href="#about" className="inline-flex min-h-11 items-center text-white underline decoration-white/40 underline-offset-4">Meet the person behind the pixels ↗</a></p></div>
          </div>
          <HeroWorkspace />
        </section>
        <div className="border-t border-white/15"><div className="mx-auto flex max-w-[1304px] flex-wrap items-center justify-between gap-4 px-6 py-5 text-xs tracking-[0.15em] text-slate-300 lg:px-0"><span>DESIGNED WITH INTENTION. BUILT WITH PRECISION.</span><div className="flex gap-7"><span>DEVELOPMENT</span><span>DESIGN</span><span>AUTOMATION</span></div><a href="#about" className="flex min-h-11 items-center gap-3 tracking-normal">Scroll to explore <span>↓</span></a></div></div>
      </main>
    </div>

    <nav aria-label="Portfolio highlights" className="border-b border-[#cdd5ce] bg-[#efeee6] px-6">
      <div className="mx-auto grid max-w-[1304px] divide-y divide-[#cdd5ce] md:grid-cols-3 md:divide-x md:divide-y-0">
        {[['Skills', 'React, PHP, MySQL & modern tools', 'code'], ['Projects', `${projects.length} projects across professional, internship, and academic work`, 'grid'], ['Experience', 'Virtual Rudra & Grow Pioneer', 'flow']].map(([title, desc, icon], i) => <a key={title} href={`#${title.toLowerCase()}`} className="group flex min-w-0 items-center gap-4 py-4 transition duration-300 hover:bg-white/60 focus-visible:ring-2 md:px-6"><span className="text-xs text-[#536473]">0{i + 1}</span><Icon name={icon} className="h-6 w-6" /><span className="min-w-0"><span className="block text-lg font-semibold">{title}</span><span className="mt-1 block text-sm text-[#536473]">{desc}</span></span><Icon name="diagonal" className="ml-auto transition-transform group-hover:-translate-y-1 group-hover:translate-x-1" /></a>)}
      </div>
    </nav>
    <section id="about" className="mx-auto grid max-w-[1304px] gap-5 px-6 py-16 lg:grid-cols-[0.85fr_1.15fr] lg:gap-8 lg:px-0">
      <Portrait />
      <div className="self-center"><SectionLabel>A little about me</SectionLabel><h2 className="text-4xl font-medium leading-tight tracking-[-0.045em] md:text-5xl">Hi, I’m {portfolioData.name || 'Mayuri'}.<br />Creative thinking,<br /><span className="font-serif italic">thoughtful code.</span></h2><p className="mt-4 max-w-xl text-sm leading-7 text-[#596675]">{portfolioData.about || 'I’m pursuing my Master of Computer Applications at R K University, with a background in web design, web application development, and mobile app development. I enjoy turning ideas into creative, practical digital solutions.'}</p><p className="mt-4 text-sm leading-7 text-[#596675]">My toolkit includes PHP, MySQL, React, and AI-assisted development with GitHub Copilot and Cloud AI. I also work with n8n for AI automation and Google Flow for AI-powered video generation. Adaptability, collaboration, and learning new technologies are central to how I work.</p><div className="mt-4 grid grid-cols-3 gap-4 border-t border-[#d8ddd9] pt-6">{['Problem solver', 'Team collaborator', 'Quick learner'].map((s, i) => <div key={s}><span className="text-xs text-[#607080]">0{i + 1}</span><p className="mt-2 text-sm font-medium">{s}</p></div>)}</div>{portfolioData.resume && <a href={portfolioData.resume} download className={`${linkClass} mt-4 border border-[#aabac1] hover:bg-white`}>Download résumé <Icon name="diagonal" /></a>}</div>
    </section>

    <section id="services" className="border-y border-[#dedfd6] bg-[#f0eee5] px-6 py-16">
      <div className="mx-auto max-w-[1304px]"><SectionLabel>What I do</SectionLabel><div className="mb-8 flex flex-wrap items-end justify-between gap-4"><h2 className="text-4xl font-medium tracking-[-0.045em] md:text-5xl">From first idea to <span className="font-serif italic">final experience.</span></h2><p className="max-w-xs text-sm leading-6 text-[#596675]">A thoughtful blend of design, development, and modern technology.</p></div><div className="grid gap-px overflow-hidden border border-[#d7dcd4] bg-[#d7dcd4] md:grid-cols-2 lg:grid-cols-3">{services.map(([icon, title, desc], i) => <article key={title} className="group bg-[#f7f4ec] p-5 transition duration-300 hover:bg-white"><div className="mb-8 flex items-center justify-between"><span className="flex h-12 w-12 items-center justify-center rounded-lg border border-[#cdd7d6] bg-[#e9eeea]"><Icon name={icon} className="h-6 w-6" /></span><span className="text-xs text-[#697586]">0{i + 1}</span></div><h3 className="text-xl font-medium tracking-tight">{title}</h3><p className="mt-3 text-sm leading-7 text-[#596675]">{desc}</p></article>)}</div></div>
    </section>

    <section id="projects" className="mx-auto max-w-[1304px] px-6 py-16 lg:px-0">
      <Reveal><SectionLabel>02 / Selected projects</SectionLabel><div className="flex flex-wrap items-end justify-between gap-4"><h2 className="text-4xl font-medium tracking-[-0.045em] md:text-5xl">Projects. Ideas made <span className="font-serif italic">visible.</span></h2><div className="flex flex-wrap gap-1 rounded-md border border-[#c3cfcf] bg-white/60 p-1" role="group" aria-label="Filter project category">{['All Work', 'Professional', 'Internship', 'Academic'].map(f => <button key={f} aria-pressed={filter === f} onClick={() => setFilter(f)} className={`min-h-11 rounded px-4 text-sm transition duration-300 focus-visible:ring-2 ${filter === f ? 'bg-[#0b2e4f] text-white shadow-sm' : 'text-[#536473] hover:bg-[#e7e9e0]'}`}>{f}<span className="ml-2 text-xs">{projects.filter(p => f === 'All Work' || p.type === f).length}</span></button>)}</div></div></Reveal>
      <p className="mb-3 mt-4 max-w-2xl text-sm leading-6 text-[#596675]">Academic applications, internship work, and professional web projects, with their supplied technologies and live links.</p>
      <p className="mb-8 text-xs text-[#536473]" aria-live="polite">{projects.filter(p => filter === 'All Work' || p.type === filter).length} projects · {filter}</p>
      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">{projects.filter(p => filter === 'All Work' || p.type === filter).map(p => <Reveal key={p.id || p.name} className="h-full min-w-0"><article className="flex h-full min-w-0 flex-col rounded-xl border border-[#cdd6d4] bg-[#fffefa] p-5 transition duration-300 hover:-translate-y-1 hover:border-[#91aab7] hover:shadow-[0_16px_40px_-20px_#0b2e4f55] focus-within:border-[#3978a8]"><p className="text-xs font-semibold tracking-widest text-[#476075]">{p.type.toUpperCase()}</p><h3 className="mt-2 text-xl font-semibold tracking-tight">{p.name}</h3><p className="mt-2 text-sm leading-6 text-[#596675]">{p.desc}</p>{p.tag && <div className="mb-4 mt-3 flex flex-wrap gap-2">{p.tag.split(' · ').filter(Boolean).map(t => <span key={t} className="rounded border border-[#d7dfda] bg-[#f0f2eb] px-2 py-1 text-xs font-medium text-[#435b68]">{t}</span>)}</div>}<div className="mt-auto flex flex-wrap gap-2 border-t border-[#e0e5de] pt-4">{p.url && <a href={p.url} target="_blank" rel="noopener noreferrer" aria-label={`Open ${p.name} live website`} className="inline-flex min-h-10 items-center justify-center gap-2 rounded-md bg-[#0b2e4f] px-3 text-sm font-medium text-white hover:bg-[#234f70] focus-visible:ring-2"><Icon name="globe" />Live demo<Icon name="diagonal" /></a>}{p.detailsUrl && <a href={p.detailsUrl} className="inline-flex min-h-10 items-center gap-2 rounded-md border border-[#aebfc8] px-3 text-sm font-medium hover:bg-[#e7edf0] focus-visible:ring-2">Details<Icon name="diagonal" /></a>}{p.secondUrl && <a href={p.secondUrl} target="_blank" rel="noopener noreferrer" className="inline-flex min-h-10 items-center gap-2 rounded-md border border-[#aebfc8] px-3 text-sm font-medium hover:bg-[#e7edf0] focus-visible:ring-2">Royal demo<Icon name="diagonal" /></a>}{p.extraLinks?.filter(link => link.url !== p.url).map(link => <a key={link.url} href={link.url} target="_blank" rel="noopener noreferrer" className="inline-flex min-h-10 items-center gap-2 rounded-md border border-[#aebfc8] px-3 text-sm font-medium hover:bg-[#e7edf0] focus-visible:ring-2">{link.label}<Icon name="diagonal" /></a>)}</div></article></Reveal>)}</div>
      <div className="mt-4 flex flex-wrap items-center justify-between gap-5 rounded-lg border border-[#c5d0d2] bg-[#e9ede8] p-5"><div><h3 className="text-lg font-medium">Explore more of my code.</h3><p className="mt-2 text-sm text-[#536473]">Individual repository URLs were not supplied. Visit my GitHub profile for available public repositories.</p></div><a href="https://github.com/Mayurizala25" target="_blank" rel="noopener noreferrer" className={`${linkClass} border border-[#0b2e4f] bg-[#0b2e4f] text-white hover:bg-[#234f70]`}><Icon name="github" />GitHub profile<Icon name="diagonal" /></a></div>
    </section>

    <section id="skills" className="bg-[#071d33] px-6 py-16 text-white"><div className="mx-auto max-w-[1304px]"><Reveal><SectionLabel light>01 / Skills & technical capabilities</SectionLabel><div className="grid gap-5 lg:grid-cols-[0.8fr_1.2fr]"><div><h2 className="text-4xl font-medium leading-tight tracking-[-0.045em] md:text-5xl">My skills.<br />Creative foundations.<br /><span className="font-serif italic text-[#b4cbd5]">Modern possibilities.</span></h2><p className="mt-4 max-w-sm text-sm leading-7 text-slate-300">From PHP and MySQL to React and Flutter, my toolkit grows with each project. I combine hands-on development, UI design, and AI-assisted workflows with a collaborative, adaptable mindset.</p><div className="mt-4 grid grid-cols-3 gap-3">{[['react', 'React'], ['code', 'PHP'], ['database', 'MySQL'], ['figma', 'Figma'], ['phone', 'Flutter'], ['flow', 'n8n']].map(([icon, name]) => <div key={name} className="flex flex-col items-center gap-3 rounded-lg border border-white/20 bg-[#12334d] p-4"><Icon name={icon} className="h-8 w-8 text-[#bfd9e5]" /><span className="text-sm font-medium">{name}</span></div>)}</div><a href="#projects" className={`${linkClass} mt-4 border border-white/30 hover:bg-white/10`}>See these skills in action<Icon name="arrow" /></a></div><div className="grid gap-4 sm:grid-cols-2">{skillGroups.map(([name, skills], i) => <div key={name} className="rounded-xl border border-white/20 bg-[#102d46] p-5 transition duration-300 hover:-translate-y-1 hover:border-[#9bbdcc] hover:bg-[#173b56]"><div className="mb-5 flex justify-between text-[#b4cbd5]"><Icon name={['react', 'code', 'database', 'phone', 'figma', 'flow', 'spark'][i]} className="h-7 w-7" /><span className="text-xs">0{i + 1}</span></div><h3 className="text-base font-semibold">{name}</h3><div className="mt-4 flex flex-wrap gap-2">{skills.split(' · ').map(s => <span key={s} className="rounded border border-white/15 bg-white/5 px-2.5 py-1.5 text-sm text-slate-200">{s}</span>)}</div></div>)}</div></div></Reveal>
      <div className="mt-14 grid items-center gap-5 border-t border-white/15 pt-14 lg:grid-cols-2"><div><SectionLabel light>AI & creative technology</SectionLabel><h3 className="text-3xl tracking-tight">Human creativity.<br /><span className="font-serif italic text-[#b4cbd5]">Intelligently supported.</span></h3><p className="mt-4 max-w-md text-sm leading-7 text-slate-300">I use GitHub Copilot, Cloud AI, and ChatGPT to support prompt writing, development, and debugging. My work also includes n8n automation and AI-powered video generation with Google Flow.</p></div><div className="grid grid-cols-2 gap-3">{[['GitHub Copilot', 'AI-assisted coding'], ['n8n', 'AI workflow automation'], ['ChatGPT & Cloud AI', 'Prompts, development & debugging'], ['Google Flow', 'AI-powered video generation']].map(([title, subtitle]) => <div key={title} className="rounded-lg border border-white/20 bg-[#102f48] p-5"><Icon name="spark" className="mb-4 text-[#b4cbd5]" /><h4 className="text-sm font-medium">{title}</h4><p className="mt-1 text-xs leading-5 text-slate-300">{subtitle}</p></div>)}</div></div>
    </div></section>

    <section className="mx-auto grid max-w-[1304px] gap-5 px-6 py-16 lg:grid-cols-2 lg:px-0">
      <div id="experience" className="min-w-0"><Reveal><SectionLabel>03 / Professional experience</SectionLabel><h2 className="text-4xl font-medium tracking-tight md:text-5xl">Experience<span className="font-serif italic"> that matters.</span></h2><div className="mt-4">{experience.map((job, i) => <article key={job.role + job.date} className="relative ml-2 border-l border-[#aebfc5] pb-6 pl-6"><span className={`absolute -left-[7px] top-7 h-3 w-3 rounded-full ring-4 ring-[#f7f4ec] ${i === 0 ? 'bg-[#0b2e4f]' : 'bg-[#3978a8]'}`} /><div className={`rounded-xl border p-5 transition duration-300 hover:shadow-md ${i === 0 ? 'border-[#0b2e4f] bg-[#0b2e4f] text-white' : 'border-[#ccd5d3] bg-[#fffefa]'}`}><div className="flex flex-wrap items-center justify-between gap-3"><p className="text-xl font-semibold tracking-tight">{job.company}</p><span className={`rounded-full border px-3 py-1 text-xs ${i === 0 ? 'border-white/30 text-slate-200' : 'border-[#cbd5d6] text-[#536473]'}`}>{job.status}</span></div><h3 className="mt-4 text-lg font-medium">{job.role}</h3><p className={`mt-2 text-sm ${i === 0 ? 'text-slate-300' : 'text-[#536473]'}`}>{job.date}</p><ul className={`mt-4 list-disc space-y-2 border-t pl-4 pt-4 text-sm leading-7 ${i === 0 ? 'border-white/20 text-slate-200' : 'border-[#dce2dc] text-[#596675]'}`}>{job.items.map(item => <li key={item}>{item}</li>)}</ul></div></article>)}</div><p className="text-xs text-[#596675]">Dates and employment status reproduced as supplied in the résumé.</p></Reveal></div>
      <div id="education"><SectionLabel>Learning & foundations</SectionLabel><h2 className="text-4xl font-medium tracking-tight">Education<span className="font-serif italic">.</span></h2><div className="mt-4 space-y-3">{education.map(([title, institution, dates, result]) => <article key={title} className="border border-[#d2d9d2] p-5"><p className="text-xs text-[#536473]">{dates}</p><h3 className="mt-2 text-xl font-medium">{title}</h3><p className="mt-2 text-sm text-[#596675]">{institution}</p><span className="mt-4 inline-flex rounded-full bg-[#e7eae1] px-3 py-1 text-xs font-medium">{result}</span></article>)}</div></div>
      <div id="certificates" className="border-t border-[#d7dcd4] pt-10"><SectionLabel>Continued learning</SectionLabel><h2 className="text-3xl tracking-tight">Certificates & recognition</h2><div className="mt-4 space-y-3">{certificates.map((cert, i) => <article key={cert.title} className="flex items-center gap-4 border border-[#d2d9d2] p-5"><span className="text-xs text-[#536473]">0{i + 1}</span><div><h3 className="text-sm font-medium">{cert.title}</h3>{cert.issuer && <p className="mt-1 text-xs text-[#596675]">{cert.issuer}{cert.issueDate ? ` · ${cert.issueDate}` : ''}</p>}{cert.description && <p className="mt-2 text-sm text-[#596675]">{cert.description}</p>}</div></article>)}</div></div>
      <div className="border-t border-[#d7dcd4] pt-10"><SectionLabel>Beyond code</SectionLabel><h2 className="text-3xl tracking-tight">A shared language.</h2><div className="mt-4 flex flex-wrap gap-3">{['English', 'Hindi', 'Gujarati'].map(l => <span key={l} className="flex items-center gap-3 rounded-full border border-[#cbd4d0] px-5 py-3 text-sm"><Icon name="globe" />{l}</span>)}</div></div>
    </section>

    <section id="contact" className="bg-[#e9ece4] px-6 py-16"><div className="mx-auto grid max-w-[1304px] gap-5 lg:grid-cols-2 lg:gap-8"><Reveal><SectionLabel>Have something in mind?</SectionLabel><h2 className="text-5xl font-medium leading-[1.12] tracking-[-0.05em] md:text-6xl">Let’s build<br />something<br /><span className="font-serif italic">meaningful.</span></h2><p className="mt-4 max-w-sm text-sm leading-7 text-[#536473]">Great experiences begin with a conversation. Share an idea, a question, or simply say hello.</p><div className="mt-4 border-t border-[#cbd3cb] pt-6"><ContactLinks /><p className="mt-4 flex items-center gap-2 text-sm text-[#536473]"><Icon name="globe" />Rajkot, India · 360001</p></div></Reveal>
      <form onSubmit={async e => { e.preventDefault(); setSaved('Sending your message…'); try { const body = new URLSearchParams({ name: form.name, email: form.email, message: form.message, contact_form: '1', csrf_token: portfolioData.csrfToken || '' }); const response = await fetch(portfolioData.contactEndpoint || window.location.pathname, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' }, body }); const result = await response.json(); setSaved(result.message || 'Message could not be sent. Please try again.'); if (result.success) setForm({ name: '', email: '', message: '' }); } catch { setSaved('Message could not be sent. Please try again.'); } }} className="self-center"><div className="grid gap-5 sm:grid-cols-2">{[['name', 'Your name', 'Alex Morgan'], ['email', 'Email address', 'you@example.com']].map(([key, label, placeholder]) => <label key={key} className="text-sm font-medium">{label}<input required type={key === 'email' ? 'email' : 'text'} autoComplete={key} value={form[key as 'name' | 'email']} onChange={e => { setForm({ ...form, [key]: e.target.value }); setSaved(''); }} placeholder={placeholder} className="mt-3 min-h-12 w-full border-b border-[#aab8b1] bg-transparent py-3 text-sm outline-none placeholder:text-[#64716f] focus:border-[#0b2e4f] focus-visible:ring-2 focus-visible:ring-[#3978a8]" /></label>)}</div><label className="mt-4 block text-sm font-medium">Tell me about your idea<textarea required rows={4} value={form.message} onChange={e => { setForm({ ...form, message: e.target.value }); setSaved(''); }} placeholder="What would you like to create?" className="mt-3 w-full resize-y border-b border-[#aab8b1] bg-transparent py-3 text-sm outline-none placeholder:text-[#64716f] focus-visible:ring-2 focus-visible:ring-[#3978a8]" /></label><button className={`${linkClass} mt-4 bg-[#0b2e4f] text-white hover:bg-[#071d33]`} type="submit">Send message <Icon name="diagonal" /></button><p className="mt-4 text-xs leading-5 text-[#536473]" role="status">{saved || 'Your message is sent securely through the portfolio contact form.'}</p></form></div></section>
    <footer className="bg-[#071d33] px-6 py-4 text-white"><div className="mx-auto flex max-w-[1304px] flex-wrap items-center justify-between gap-4"><div><a href="#home" className="inline-flex min-h-11 items-center text-2xl font-semibold tracking-tighter">{portfolioData.name || 'Mayuri Zala'}.</a><p className="mt-1 text-sm text-slate-300">Thoughtful design. Meaningful development.</p></div><div className="flex flex-wrap gap-4">{['About', 'Projects', 'Contact'].map(n => <a key={n} className="flex min-h-11 items-center text-sm text-slate-300 hover:text-white focus-visible:ring-2" href={`#${n.toLowerCase()}`}>{n}</a>)}<a className="flex min-h-11 items-center text-sm text-slate-300 focus-visible:ring-2" href={portfolioData.links?.github || 'https://github.com/Mayurizala25'} target="_blank" rel="noopener noreferrer">GitHub ↗</a><a className="flex min-h-11 items-center text-sm text-slate-300 focus-visible:ring-2" href={portfolioData.links?.linkedin || 'https://linkedin.com/in/mayuri-zala-25mz'} target="_blank" rel="noopener noreferrer">LinkedIn ↗</a></div><p className="text-xs text-slate-300">© {new Date().getFullYear()} {portfolioData.name || 'Mayuri Zala'}. Crafted with intention.</p><a href="#home" aria-label="Back to top" className="flex h-11 w-11 items-center justify-center border border-white/25 focus-visible:ring-2">↑</a></div></footer>
  </div>;
}
