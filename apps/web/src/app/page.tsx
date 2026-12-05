import { CtaBand } from '../components/home/CtaBand';
import { FeaturedProducts } from '../components/home/FeaturedProducts';
import { Hero } from '../components/home/Hero';
import { ServicesPreview } from '../components/home/ServicesPreview';
import { TrustPoints } from '../components/home/TrustPoints';

export default function Home() {
  return (
    <main>
      <Hero />
      <TrustPoints />
      <ServicesPreview />
      <FeaturedProducts />
      <CtaBand />
    </main>
  );
}
