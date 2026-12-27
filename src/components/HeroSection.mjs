import { hero, heroOffer } from '../content.mjs';
import { LeadSteps } from './LeadSteps.mjs';
import { Perks } from './Perks.mjs';
import { drawings } from './drawings.mjs';

export const HeroSection = () => `
<section class="hero" id="top">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1><span data-t="headline">${hero.social.none.problem}</span> <span class="offer" data-t="offer">${heroOffer.social}</span></h1>
      <p class="sub" data-t="sub">${hero.social.none.sub}</p>
    </div>
    <div class="hero-form lead-box" id="hero-form-box" data-current-step="1" data-form-box>
      ${LeadSteps({ id: 'hero-form' })}
    </div>
    <div class="hero-side">
    <figure class="hero-art">
      <div data-art="implant">${drawings.implant}</div>
      <div data-art="composite" hidden>${drawings.composite}</div>
      <div data-art="laminate" hidden>${drawings.laminate}</div>
      <figcaption>بخش پررنگ، چیزیه که توی درمان <b data-t="artname">ایمپلنت</b> اضافه می‌شه.</figcaption>
    </figure>
    ${Perks()}
    </div>
  </div>
</section>`;
