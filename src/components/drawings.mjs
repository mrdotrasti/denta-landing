// Explanatory cross-sections. The teal part is what the treatment adds.
const tooth = (x, extra = '') =>
  `<path ${extra} transform="translate(${x} 128)" d="M-29-62C-33-32-25-12-20 0C-17 42-8 82 0 86C8 82 17 42 20 0C25-12 33-32 29-62C24-75 9-72 0-69C-9-72-24-75-29-62Z"/>`;
const gum = (d) => `<path class="d-gum" d="${d}"/>`;
const front = 'M0 140Q16 116 34 138Q56 154 78 138Q90 118 104 138Q132 154 156 138Q160 126 164 138Q188 154 216 138Q230 118 242 138Q264 154 286 138Q304 116 320 140V240H0Z';

export const drawings = {
  implant: `<svg viewBox="0 0 320 240" aria-hidden="true"><g class="d-tooth">${tooth(90)}${tooth(230)}</g>${gum(front)}<g class="d-root">${tooth(90)}${tooth(230)}</g>
<path class="d-add" d="M147 146H173L170 206Q160 216 150 206Z"/><path class="d-line" d="M145 156L175 162M146 168L174 174M147 180L173 186M149 192L171 198"/>
<path class="d-add2" d="M150 146L153 116H167L170 146Z"/><path class="d-tooth" d="M131 66C127 96 135 116 140 128H180C185 116 193 96 189 66C184 53 169 56 160 59C151 56 136 53 131 66Z"/></svg>`,
  composite: `<svg viewBox="0 0 320 240" aria-hidden="true"><g class="d-tooth">${tooth(90)}${tooth(160)}${tooth(230)}</g>${gum(front)}<g class="d-root">${tooth(90)}${tooth(160)}${tooth(230)}</g>
<path class="d-add" d="M160 59C169 56 184 53 189 66C191 82 190 93 187 104C180 86 172 84 166 76C163 70 159 66 160 59Z"/><path class="d-shine" d="M175 66Q183 66 184 78"/></svg>`,
  laminate: `<svg viewBox="0 0 320 240" aria-hidden="true"><path class="d-tooth" d="M168 36C152 62 138 104 142 140C146 178 164 214 178 222C190 206 206 170 204 140C204 108 192 62 180 38Q174 30 168 36Z"/>${gum('M0 150Q80 138 128 146Q142 150 146 158C152 190 168 216 178 222C190 208 202 184 204 158Q212 146 240 146Q290 142 320 152V240H0Z')}
<path class="d-add" d="M146 30C124 62 108 104 112 138Q117 143 122 138C120 106 134 66 155 37Q153 29 146 30Z"/><path class="d-arrow" d="M66 88H98M90 80L98 88L90 96"/></svg>`,
};
