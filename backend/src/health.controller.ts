import { Controller, Get } from '@nestjs/common';
import { ApiOperation, ApiTags } from '@nestjs/swagger';
import { Public } from './common/public.decorator.js';

@ApiTags('Health')
@Controller()
export class HealthController {
  @Public() @Get('health') @ApiOperation({ summary: 'Check API availability' })
  health() { return { service: 'E-TRADE API', framework: 'NestJS', status: 'ok' }; }
}
