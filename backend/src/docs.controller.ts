import { Controller, Get, Header } from '@nestjs/common';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { Public } from './common/public.decorator.js';

@Controller()
export class DocsController {
  @Public() @Get('docs') @Header('Content-Type', 'application/yaml; charset=utf-8')
  async openApiYaml() { return readFile(resolve(process.cwd(), '..', 'openapi.yaml'), 'utf8'); }
}
