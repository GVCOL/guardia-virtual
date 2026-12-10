import { BuildingIcon, CameraIcon, SatelliteIcon } from '../home/Icons';

// Static copy on purpose: sample service content is draft.
export const overviewServices = [
  {
    icon: <CameraIcon />,
    title: 'Cámaras de seguridad',
    text: 'Diseñamos, vendemos e instalamos su sistema de videovigilancia: cámaras, grabador, cableado y configuración para ver sus imágenes desde el celular.',
    tag: 'Disponible',
  },
  {
    icon: <BuildingIcon />,
    title: 'Videocitofonía y control de acceso',
    text: 'Pantallas en cada apartamento, frente de calle, apertura de puertas con tarjeta y desde la aplicación, para edificios y conjuntos residenciales.',
    tag: 'Disponible',
  },
  {
    icon: <SatelliteIcon />,
    title: 'Internet satelital',
    text: 'Conectividad para fincas y zonas donde el internet tradicional no llega, instalada en Antioquia.',
    tag: 'Cotización próximamente',
  },
];
