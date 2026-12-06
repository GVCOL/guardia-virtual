import type { QuoteInputErrorCode } from './types';

export class QuoteInputError extends Error {
  readonly code: QuoteInputErrorCode;
  constructor(code: QuoteInputErrorCode, message?: string) {
    super(message ?? code);
    this.name = 'QuoteInputError';
    this.code = code;
  }
}
