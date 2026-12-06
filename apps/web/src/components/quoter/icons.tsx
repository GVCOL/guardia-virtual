import type { ReactNode } from 'react';

const PATHS: Record<string, ReactNode> = {
  casa: <path d="M3 11.5 12 4l9 7.5M5.5 10v10h13V10M10 20v-5.5h4V20" />,
  local: (
    <path d="M4 9.5 5.5 4h13L20 9.5M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0M5.5 12.5V20h13v-7.5M10 20v-4.5h4V20" />
  ),
  bodega: <path d="M3 9.5 12 4l9 5.5V20H3ZM7 20v-7h10v7M7 15.5h10M7 17.8h10" />,
  edificio: (
    <path d="M6 20V4h12v16M3 20h18M9.5 8h1M13.5 8h1M9.5 12h1M13.5 12h1M10.5 20v-4h3v4" />
  ),
  entrada: <path d="M7 20V4h10v16M5 20h14M14 12.2v.1" />,
  patio: (
    <path d="M12 21v-8M12 13c0-3 2-5 5-5 0 3-2 5-5 5ZM12 15c0-2.5-1.7-4.2-4.5-4.2 0 2.5 1.7 4.2 4.5 4.2ZM6 21h12" />
  ),
  parqueadero: (
    <path d="M5 16.5v-4l1.7-4.5h10.6L19 12.5v4M5 16.5h14M5 16.5V19h2.5v-2.5M16.5 19h2.5v-2.5M7 12.5h10" />
  ),
  caja: (
    <path d="M7 8V4h10v4M5 8h14l1 4v6H4v-6ZM8 12.5h1M11.5 12.5h1M15 12.5h1M8 15.5h8" />
  ),
  pasillo: <path d="M8 21 10 3h4l2 18M12 6.5v2.5M12 12v2.5M12 17.5V20" />,
  camaras: <path d="M3 8.5h13v7H3ZM16 11l5-2.5v7L16 13M7 20h5M9.5 15.5V20" />,
  internet: (
    <path d="M12 21v-8M12 13a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM7.5 7a6.4 6.4 0 0 1 9 0M4.6 4.2a10.4 10.4 0 0 1 14.8 0M8 21h8" />
  ),
};

export function Icon({
  name,
  className,
}: {
  name: string;
  className?: string;
}) {
  const path = PATHS[name];
  if (!path) return null;
  return (
    <svg
      aria-hidden="true"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.6"
      strokeLinecap="round"
      strokeLinejoin="round"
      className={className ?? 'size-6'}
    >
      {path}
    </svg>
  );
}
