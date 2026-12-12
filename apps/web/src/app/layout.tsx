import type { Metadata } from 'next';
import { Inter } from 'next/font/google';
import type { ReactNode } from 'react';
import { PageViewsEntry } from '#page-views-entry';
import { Analytics } from '../components/layout/Analytics';
import { BackToTop } from '../components/layout/BackToTop';
import { Footer } from '../components/layout/Footer';
import { Header } from '../components/layout/Header';
import { WhatsAppButton } from '../components/layout/WhatsAppButton';
import { siteConfig } from '../lib/site';
import '../styles/globals.css';

const inter = Inter({
  subsets: ['latin'],
  variable: '--font-inter',
  display: 'swap',
});

export const metadata: Metadata = {
  ...(siteConfig.url && { metadataBase: new URL(siteConfig.url) }),
  title: { default: 'Guardia Virtual', template: '%s | Guardia Virtual' },
  description: 'Seguridad electrónica en Antioquia.',
  // Preview mode (placeholder photos allowed): keep the site out of search.
  ...(process.env.ALLOW_PLACEHOLDERS === 'true' && {
    robots: { index: false, follow: false },
  }),
};

export default function RootLayout({ children }: { children: ReactNode }) {
  return (
    <html lang="es" className={inter.variable}>
      <body className="flex min-h-screen flex-col font-sans antialiased">
        <a
          href="#contenido"
          className="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-primary focus:px-4 focus:py-2 focus:text-on-primary focus:outline-2 focus:outline-offset-2 focus:outline-on-surface"
        >
          Saltar al contenido
        </a>
        <Header />
        <main id="contenido" className="flex-1">
          {children}
        </main>
        <Footer />
        <WhatsAppButton />
        <BackToTop />
        <Analytics />
        <PageViewsEntry />
      </body>
    </html>
  );
}
